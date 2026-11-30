<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImageRequest;
use App\Http\Services\PixelforgeService;
use App\Models\Image;
use App\Models\User;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use function count;
use function sprintf;

class ImagesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @param Request $request Http request instance.
     * @return Response
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));

        $perPage = 12;
        $columns = [
            'id',
            'prompt',
            'size',
            'quality',
            'status',
            'image_url',
            'rate_total'
        ];
        $images = Image::query()
            ->where('user_id', Auth::id())
            ->when($search !== '', fn ($query) => $query->where('prompt', 'like', "%$search%"))
            ->when($status !== '' && $status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate($perPage, $columns)
            ->withQueryString();

        return Inertia::render('Dashboard', [
            'images' => $images,
            'filters' => [
                'search' => $search,
                'status' => $status !== '' ? $status : 'all',
            ],
        ]);
    }

    /**
     * Display a specified resource.
     *
     * @param Request $request Http request instance.
     * @param Image $image Image model instance.
     * @return Response
     */
    public function show(Request $request, Image $image): Response
    {
        abort_if($image->user_id !== $request->user()->id, 403);
        return Inertia::render('Detail', compact('image'));
    }

    /**
     * Display a listing of the resource.
     *
     * @param Request $request Form request instance.
     * @return Response
     */
    public function usage(Request $request): Response
    {
        $endDate = now();
        $startDate = now()->subDays(30)->startOfDay();

        $images = Image::query()
            ->select([
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as total_images'),
                DB::raw('COALESCE(SUM(usage_input_text_tokens), 0) as total_input_text_tokens'),
                DB::raw('COALESCE(SUM(usage_input_image_tokens), 0) as total_input_image_tokens'),
                DB::raw('COALESCE(SUM(usage_output_tokens), 0) as total_output_tokens'),
                DB::raw('COALESCE(SUM(usage_reasoning_tokens), 0) as total_reasoning_tokens'),
                DB::raw('ROUND(COALESCE(SUM(rate_total), 0), 7) as real_amount'),
                DB::raw('ROUND(COALESCE(SUM(rate_total), 0) * 1.25, 7) as amount'),
            ])
            ->where('user_id', Auth::id())
            ->where('status', 'succeeded')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderByDesc('date')
            ->get()
            ->keyBy('date')
            ->toArray();

        $dailyUsages = collect(CarbonPeriod::create($startDate, $endDate))
            ->reverse()
            ->values()
            ->map(function (CarbonInterface $carbonDate) use ($images) {
                $dateKey = $carbonDate->toDateString();
                $row = $images[$dateKey] ?? null;

                return [
                    'date' => $dateKey,
                    'total_images' => (int) ($row['total_images'] ?? 0),
                    'total_input_text_tokens' => (int) ($row['total_input_text_tokens'] ?? 0),
                    'total_input_image_tokens' => (int) ($row['total_input_image_tokens'] ?? 0),
                    'total_output_tokens' => (int) ($row['total_output_tokens'] ?? 0),
                    'total_reasoning_tokens' => (int) ($row['total_reasoning_tokens'] ?? 0),
                    'real_amount' => number_format((float) ($row['real_amount'] ?? 0), 7, '.', ''),
                    'amount' => number_format((float) ($row['amount'] ?? 0), 7, '.', ''),
                ];
            });

        return Inertia::render('Usage', [
            'dailyUsage' => $dailyUsages,
            'period' => [
                'from' => $startDate->toDateString(),
                'to' => $endDate->toDateString(),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param ImageRequest $request Form request instance.
     * @return RedirectResponse
     */
    public function store(ImageRequest $request, PixelforgeService $pixelforge): RedirectResponse
    {
        $prompt = (string) $request->input('prompt');
        $size = (string) ($request->input('size') ?? '1536x1024');
        $quality = (string) ($request->input('quality') ?? 'high');
        $referenceImages = $request->input('referenceImages', []);

        // 1. Estimate required balance (in cents, including +25% markup)
        $pricing = Cache::remember('pixelforge_pricing', 3600, $pixelforge->pricing(...),);
        $estimatedCostCents = $this->estimateCostInCents(
            pricing: $pricing,
            prompt: $prompt,
            size: $size,
            quality: $quality,
            referenceImages: $referenceImages,
        );

        $image = DB::transaction(function () use ($request, $estimatedCostCents, $referenceImages) {
            $user = User::query()
                ->whereKey(Auth::id())
                ->lockForUpdate()
                ->firstOrFail();
            if ((float)$user->balance < $estimatedCostCents) {
                throw ValidationException::withMessages([
                    'prompt' => sprintf('Insufficient balance. Estimated cost is %.2f¢, your balance is %.2f¢.', $estimatedCostCents, (float) $user->balance),
                ]);
            }

            return Image::create([
                ...$request->safe()->except('referenceImages'),
                'user_id' => $user->id,
                'reference_images' => $referenceImages,
            ]);
        });

        try {
            $response = $pixelforge->generate(
                prompt: $prompt,
                size: $size,
                quality: $quality,
                referenceImages: $referenceImages,
                metaData: ['image_id' => (string) $image->id],
            );

            $image->update(['generation_id' => $response['id']]);
        } catch (RequestException $e) {
            $image->delete();

            return back()->withErrors([
                'prompt' => 'Image generation failed: ' . ($e->response?->json('message') ?? $e->getMessage()),
            ]);
        }

        return back();
    }

    /**
     * Estimate the generation cost in cents (including the 25% markup).
     *
     * @param  array<string, mixed>  $pricing  Cached pricing matrix from Pixelforge API.
     * @param  string  $prompt  Text prompt used to calculate input text tokens.
     * @param  string  $size  Target image dimensions (e.g. "1024x1024").
     * @param  string  $quality  Target quality tier ("low", "medium", or "high").
     * @param  array<int, string>  $referenceImages  List of reference image URLs (max 14).
     * @return float
     */
    protected function estimateCostInCents(array $pricing, string $prompt, string $size, string $quality, array $referenceImages = []): float {
        $rates = $pricing['rates'] ?? [];
        $tokens = $pricing['tokens'] ?? [];
        $perMillion = 1000000;
        $markup = 1.25;

        $charsPerToken = (int) ($tokens['characters_per_text_token'] ?? 4) ?: 4;
        $promptTokens = (int) ceil(mb_strlen($prompt) / $charsPerToken);
        $promptCost = ($promptTokens / $perMillion) * ((float) ($rates['input_text_tokens'] ?? 0) * $markup);

        $imageCount = count($referenceImages);
        $imageTokens = $imageCount * (int) ($tokens['per_reference_image'] ?? 765);
        $imageCost = ($imageTokens / $perMillion) * ((float) ($rates['input_image_tokens'] ?? 0) * $markup);

        $outputTokens = (int) ($tokens['output'][$quality][$size] ?? 0);
        $outputCost = ($outputTokens / $perMillion) * ((float) ($rates['output_tokens'] ?? 0) * $markup);

        $reasoningTokens = (int) ($tokens['reasoning'][$quality]['max'] ?? 0);
        $reasoningCost = ($reasoningTokens / $perMillion) * ((float) ($rates['reasoning_tokens'] ?? 0) * $markup);

        $totalUsd = $promptCost + $imageCost + $outputCost + $reasoningCost;

        return round($totalUsd * 100, 4);
    }
}
