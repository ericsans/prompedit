<?php

namespace App\Http\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PixelforgeService
{
    protected string $endpoint;
    protected string $apiKey;

    public function __construct()
    {
        $this->endpoint = config('services.pixelforge.endpoint', 'https://pixelforge.promptedit.dev/v1/');
        $this->apiKey = (string)config('services.pixelforge.key');
    }

    /**
     * Get an image via Pixelforge API.
     *
     * @return array
     * @throws RequestException
     */
    public function pricing(): array {
        $response = Http::baseUrl($this->endpoint)
            ->withToken($this->apiKey)
            ->acceptJson()
            ->get('pricing');

        $response->throw();

        return $response->json();
    }

    /**
     * Generate an image via Pixelforge API.
     *
     * @param string $prompt
     * @param string $size
     * @param string $quality
     * @param array $referenceImages
     * @param array $metaData
     * @return array
     */
    public function generate(string $prompt, string $size = '1536x1024', string $quality = 'high', array $referenceImages = [], array $metaData = []): array {
        $heeaders = [
            'Idempotency-Key' => (string)Str::uuid(),
        ];

        $payload = [
            'prompt' => $prompt,
            'size' => $size,
            'quality' => $quality,
            'reference_images' => $referenceImages,
            'metadata' => $metaData,
        ];

        $response = Http::baseUrl($this->endpoint)
            ->withToken($this->apiKey)
            ->acceptJson()
            ->withHeaders($heeaders)
            ->post('generations', $payload);

        $response->throw();

        return $response->json();
    }
}
