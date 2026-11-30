<?php

namespace App\Http\Controllers\Webhook;

use App\Models\Image;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PixelforgeController
{
    public function __invoke(Request $request): Response
    {
        $payload = $request->getContent();
        $signature = [];
        foreach (explode(',', (string) $request->header('Pixelforge-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $signature[$key] = $value;
        }

        $timestamp = (int) ($signature['t'] ?? 0);
        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", config('services.pixelforge.webhook_secret'));
        if (!hash_equals($expected, $signature['v1'] ?? '') || abs(time() - $timestamp) > 300) {
            abort(400, 'Invalid Pixelforge signature');
        }

        $event = json_decode($payload, true);

        $data = $event['data']['object'] ?? [];
        $imageId = $data['metadata']['image_id'] ?? null;
        $generateId = $data['id'] ?? null;
        if (! $imageId || ! $generateId) {
            abort(400, 'Missing image_id or generation_id');
        }

        DB::transaction(function () use ($event, $data, $imageId, $generateId) {
            $image = Image::query()
                ->where('id', $imageId)
                ->where('generation_id', $generateId)
                ->lockForUpdate()
                ->first();
            if (!$image) {
                abort(404, 'Image not found');
            }

            if ($image->completed_at !== null) {
                return;
            }

            $usage = $data['usage'] ?? [];
            $rates = $data['rates'] ?? [];
            $rateTotal = ((($usage['input_text_tokens'] ?? 0) * (float) ($rates['input_text_tokens'] ?? 0)) +
                          (($usage['input_image_tokens'] ?? 0) * (float) ($rates['input_image_tokens'] ?? 0)) +
                          (($usage['output_tokens'] ?? 0) * (float) ($rates['output_tokens'] ?? 0)) +
                          (($usage['reasoning_tokens'] ?? 0) * (float) ($rates['reasoning_tokens'] ?? 0))
                         ) / 1_000_000;
            $totalBilled = round(($rateTotal * 1.25) * 100, 7);

            if (($event['type'] ?? '') === 'generation.succeeded' && $image->user_id) {
                $user = User::query()
                    ->whereKey($image->user_id)
                    ->lockForUpdate()
                    ->first();
                if (! $user || (float) $user->balance < $totalBilled) {
                    $image->update([
                        'status' => 'failed',
                        'completed_at' => now(),
                    ]);

                    return;
                }

                $user->decrement('balance', $totalBilled);
            }

            $image->update([
                'image_url' => $data['image_url'] ?? null,
                'image_url_expires_at' => $data['image_url_expires_at'] ?? null,
                'status' => $data['status'] ?? 'failed',
                'usage_input_text_tokens' => $usage['input_text_tokens'] ?? 0,
                'usage_input_image_tokens' => $usage['input_image_tokens'] ?? 0,
                'usage_output_tokens' => $usage['output_tokens'] ?? 0,
                'usage_reasoning_tokens' => $usage['reasoning_tokens'] ?? 0,
                'usage_total_tokens' => $usage['total_tokens'] ?? 0,
                'rate_input_text_tokens' => $rates['input_text_tokens'] ?? 0,
                'rate_input_image_tokens' => $rates['input_image_tokens'] ?? 0,
                'rate_output_tokens' => $rates['output_tokens'] ?? 0,
                'rate_reasoning_tokens' => $rates['reasoning_tokens'] ?? 0,
                'rate_total' => $rateTotal,
                'completed_at' => ($event['type'] ?? '') === 'generation.processing' ? null : $data['completed_at'],
            ]);
        });

        return response()->noContent();
    }
}
