<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MediaStorageService
{
    /**
     * Resolve Cloudinary credentials from explicit config or CLOUDINARY_URL.
     *
     * @return array{cloud_name: ?string, api_key: ?string, api_secret: ?string, folder: string}
     */
    public function cloudinaryConfig(): array
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $apiKey = config('services.cloudinary.api_key');
        $apiSecret = config('services.cloudinary.api_secret');
        $folder = (string) (config('services.cloudinary.folder') ?: 'omah-amah');
        $url = config('services.cloudinary.url');

        if ((empty($cloudName) || empty($apiKey) || empty($apiSecret)) && !empty($url)) {
            $parsed = parse_url($url);
            if (is_array($parsed)) {
                $cloudName = $cloudName ?: ($parsed['host'] ?? null);
                $apiKey = $apiKey ?: (isset($parsed['user']) ? urldecode($parsed['user']) : null);
                $apiSecret = $apiSecret ?: (isset($parsed['pass']) ? urldecode($parsed['pass']) : null);
            }
        }

        return [
            'cloud_name' => $cloudName ?: null,
            'api_key' => $apiKey ?: null,
            'api_secret' => $apiSecret ?: null,
            'folder' => trim($folder, '/') ?: 'omah-amah',
        ];
    }

    /**
     * Determine whether Cloudinary uploads are configured.
     */
    public function usesCloudinary(): bool
    {
        $cfg = $this->cloudinaryConfig();

        return !empty($cfg['cloud_name'])
            && !empty($cfg['api_key'])
            && !empty($cfg['api_secret']);
    }

    /**
     * Upload an image to Cloudinary when configured, otherwise to the local public disk.
     */
    public function uploadImage(UploadedFile $file, string $subFolder, bool $asWebUrl = true): string
    {
        $cleanSubFolder = trim($subFolder, '/');

        if (!$this->usesCloudinary()) {
            $path = $file->store($cleanSubFolder, 'public');

            return $asWebUrl ? '/storage/' . $path : $path;
        }

        $cfg = $this->cloudinaryConfig();
        $targetFolder = $cfg['folder'] . '/' . $cleanSubFolder;
        $timestamp = time();
        $signature = $this->signParams([
            'folder' => $targetFolder,
            'timestamp' => $timestamp,
        ], $cfg['api_secret']);

        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new RuntimeException('Gagal membaca file gambar yang diunggah.');
        }

        $endpoint = "https://api.cloudinary.com/v1_1/{$cfg['cloud_name']}/image/upload";

        $response = Http::timeout(20)
            ->attach('file', $contents, $file->getClientOriginalName() ?: 'upload.jpg')
            ->post($endpoint, [
                'api_key' => $cfg['api_key'],
                'folder' => $targetFolder,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ]);

        if ($response->failed() || empty($response->json('secure_url'))) {
            Log::warning('Cloudinary upload failed', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);
            throw new RuntimeException('Gagal mengunggah gambar ke Cloudinary.');
        }

        return (string) $response->json('secure_url');
    }

    /**
     * Delete a stored image from Cloudinary or local public disk.
     */
    public function deleteImage(?string $storedPath): void
    {
        if (empty($storedPath)) {
            return;
        }

        if ($this->isCloudinaryUrl($storedPath)) {
            $this->deleteFromCloudinary($storedPath);

            return;
        }

        if (str_starts_with($storedPath, 'http://') || str_starts_with($storedPath, 'https://')) {
            if (!str_contains($storedPath, '/storage/')) {
                return;
            }
        }

        $relative = str_contains($storedPath, '/storage/')
            ? Str::after($storedPath, '/storage/')
            : ltrim($storedPath, '/');

        if ($relative !== '' && Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }

    public function isCloudinaryUrl(string $url): bool
    {
        return str_contains($url, 'res.cloudinary.com/') && str_contains($url, '/image/upload/');
    }

    public function extractCloudinaryPublicId(string $url): ?string
    {
        if (!$this->isCloudinaryUrl($url)) {
            return null;
        }

        $afterUpload = Str::after($url, '/image/upload/');
        $afterUpload = Str::before($afterUpload, '?');

        // Remove optional transformation segments or version segment (e.g. v1700000000/)
        $afterUpload = preg_replace('#^(?:[^/]*,[^/]*/)*v\d+/#', '', $afterUpload);

        $publicId = preg_replace('/\.[^.\/]+$/', '', (string) $afterUpload);

        return $publicId !== '' ? $publicId : null;
    }

    private function deleteFromCloudinary(string $url): void
    {
        if (!$this->usesCloudinary()) {
            return;
        }

        $publicId = $this->extractCloudinaryPublicId($url);
        if (!$publicId) {
            return;
        }

        $cfg = $this->cloudinaryConfig();
        $timestamp = time();
        $signature = $this->signParams([
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ], $cfg['api_secret']);

        try {
            Http::asForm()->timeout(10)->post(
                "https://api.cloudinary.com/v1_1/{$cfg['cloud_name']}/image/destroy",
                [
                    'public_id' => $publicId,
                    'api_key' => $cfg['api_key'],
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Cloudinary delete failed', ['message' => $e->getMessage()]);
        }
    }

    private function signParams(array $params, string $apiSecret): string
    {
        ksort($params);

        $pairs = [];
        foreach ($params as $key => $value) {
            $pairs[] = "{$key}={$value}";
        }

        return sha1(implode('&', $pairs) . $apiSecret);
    }
}
