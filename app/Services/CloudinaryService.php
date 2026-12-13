<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudinaryService
{
    /**
     * Determine whether Cloudinary credentials are configured.
     */
    public function isConfigured(): bool
    {
        $hasCloudName = filled(config('services.cloudinary.cloud_name'));
        $hasSignedKeys = filled(config('services.cloudinary.api_key'))
            && filled(config('services.cloudinary.api_secret'));
        $hasUploadPreset = filled(config('services.cloudinary.upload_preset'));

        return $hasCloudName && ($hasSignedKeys || $hasUploadPreset);
    }

    /**
     * Upload an UploadedFile to Cloudinary and return its secure URL.
     */
    public function uploadFile(UploadedFile $file, string $folder): string
    {
        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new RuntimeException('Unable to read uploaded file contents.');
        }

        return $this->uploadRaw($contents, $file->getClientOriginalName(), $folder);
    }

    /**
     * Upload raw file bytes to Cloudinary and return its secure URL.
     */
    public function uploadRaw(string $contents, string $filename, string $folder): string
    {
        $cloudName = (string) config('services.cloudinary.cloud_name');
        $apiKey = (string) config('services.cloudinary.api_key');
        $apiSecret = (string) config('services.cloudinary.api_secret');
        $uploadPreset = (string) config('services.cloudinary.upload_preset');

        $payload = [
            'folder' => trim($folder, '/'),
        ];

        if ($apiKey !== '' && $apiSecret !== '') {
            $timestamp = time();
            $params = [
                'folder' => $payload['folder'],
                'timestamp' => $timestamp,
            ];
            $payload['api_key'] = $apiKey;
            $payload['timestamp'] = $timestamp;
            $payload['signature'] = $this->sign($params, $apiSecret);
        } elseif ($uploadPreset !== '') {
            $payload['upload_preset'] = $uploadPreset;
        } else {
            throw new RuntimeException('Cloudinary credentials are not configured.');
        }

        $response = Http::asMultipart()
            ->attach('file', $contents, $filename)
            ->post("https://api.cloudinary.com/v1_1/{$cloudName}/auto/upload", $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Cloudinary upload failed: '.$response->body());
        }

        $secureUrl = $response->json('secure_url');
        if (! is_string($secureUrl) || $secureUrl === '') {
            throw new RuntimeException('Cloudinary response did not include secure_url.');
        }

        return $secureUrl;
    }

    /**
     * Delete a Cloudinary asset by its URL if it belongs to this cloud.
     */
    public function deleteByUrl(string $url): bool
    {
        if (
            blank(config('services.cloudinary.cloud_name'))
            || blank(config('services.cloudinary.api_key'))
            || blank(config('services.cloudinary.api_secret'))
            || ! str_contains($url, 'res.cloudinary.com')
        ) {
            return false;
        }

        $publicId = $this->extractPublicId($url);
        if ($publicId === null) {
            return false;
        }

        $cloudName = (string) config('services.cloudinary.cloud_name');
        $apiKey = (string) config('services.cloudinary.api_key');
        $apiSecret = (string) config('services.cloudinary.api_secret');

        $timestamp = time();
        $params = [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];

        $response = Http::asForm()->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy", [
            'api_key' => $apiKey,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
            'signature' => $this->sign($params, $apiSecret),
        ]);

        return $response->successful();
    }

    /**
     * Extract the Cloudinary public_id from a delivery URL.
     */
    private function extractPublicId(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }

        $marker = '/upload/';
        $position = strpos($path, $marker);
        if ($position === false) {
            return null;
        }

        $afterUpload = substr($path, $position + strlen($marker));
        $afterUpload = preg_replace('/^v\d+\//', '', $afterUpload) ?? $afterUpload;
        $withoutExtension = preg_replace('/\.[^.\/]+$/', '', $afterUpload);

        return $withoutExtension !== '' ? $withoutExtension : null;
    }

    /**
     * Generate a Cloudinary SHA-1 request signature.
     *
     * @param  array<string, int|string>  $params
     */
    private function sign(array $params, string $apiSecret): string
    {
        ksort($params);

        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = "{$key}={$value}";
        }

        return sha1(implode('&', $parts).$apiSecret);
    }
}
