<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Image;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $customers = User::query()
            ->where('is_admin', false)
            ->orderByDesc('id')
            ->paginate(10, ['id', 'name', 'email', 'balance', 'created_at'], 'customers_page');

        $perPage = 10;
        $columns = [
            'id',
            'user_id',
            'prompt',
            'size',
            'quality',
            'status',
            'image_url',
            'usage_total_tokens',
            'rate_total',
            'created_at',
        ];
        $recentImages = Image::query()
            ->with('user:id,name,email')
            ->latest()
            ->paginate($perPage, $columns);

        $stats = [
            'customersCount' => User::query()->where('is_admin', false)->count(),
            'totalCustomerBalance' => (string) User::query()->where('is_admin', false)->sum('balance'),
            'imagesCount' => Image::query()->count(),
            'totalTokens' => (int) Image::query()->sum('usage_total_tokens'),
            'totalBilling' => (string) Image::query()->sum('rate_total'),
        ];

        return Inertia::render('admin/Dashboard', [
            'stats' => $stats,
            'customers' => $customers,
            'recentImages' => $recentImages,
        ]);
    }

    /**
     * Display the specified image detail for admin.
     *
     * @param  Image  $image  Image model instance.
     * @return Response
     */
    public function show(Image $image): Response
    {
        $image->load('user:id,name,email');
        return Inertia::render('admin/Detail', compact('image'));
    }
}
