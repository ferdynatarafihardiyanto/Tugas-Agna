<?php

namespace Tests\Unit;

use App\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageServiceTest extends TestCase
{
    public function test_uses_local_public_disk_when_cloudinary_is_unconfigured(): void
    {
        Storage::fake('public');

        config([
            'services.cloudinary.cloud_name' => null,
            'services.cloudinary.api_key' => null,
            'services.cloudinary.api_secret' => null,
            'services.cloudinary.url' => null,
        ]);

        $service = new MediaStorageService();
        $this->assertFalse($service->usesCloudinary());

        $file = UploadedFile::fake()->image('room.jpg', 400, 300);
        $storedUrl = $service->uploadImage($file, 'rooms', true);

        $this->assertStringStartsWith('/storage/rooms/', $storedUrl);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $storedUrl));

        $service->deleteImage($storedUrl);
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $storedUrl));
    }

    public function test_parses_cloudinary_url_and_uploads_and_deletes_via_signed_api(): void
    {
        config([
            'services.cloudinary.cloud_name' => null,
            'services.cloudinary.api_key' => null,
            'services.cloudinary.api_secret' => null,
            'services.cloudinary.url' => 'cloudinary://123456:mysecret@mycloud',
            'services.cloudinary.folder' => 'omah-amah',
        ]);

        $fakeUrl = 'https://res.cloudinary.com/mycloud/image/upload/v1700000000/omah-amah/rooms/kamar123.jpg';

        Http::fake([
            'https://api.cloudinary.com/v1_1/mycloud/image/upload' => Http::response([
                'secure_url' => $fakeUrl,
                'public_id' => 'omah-amah/rooms/kamar123',
            ], 200),
            'https://api.cloudinary.com/v1_1/mycloud/image/destroy' => Http::response([
                'result' => 'ok',
            ], 200),
        ]);

        $service = new MediaStorageService();
        $this->assertTrue($service->usesCloudinary());

        $file = UploadedFile::fake()->image('kamar.jpg', 600, 400);
        $uploaded = $service->uploadImage($file, 'rooms', true);

        $this->assertSame($fakeUrl, $uploaded);
        $this->assertSame('omah-amah/rooms/kamar123', $service->extractCloudinaryPublicId($fakeUrl));

        $service->deleteImage($fakeUrl);

        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            if ($request->url() === 'https://api.cloudinary.com/v1_1/mycloud/image/destroy') {
                return $request['public_id'] === 'omah-amah/rooms/kamar123'
                    && $request['api_key'] === '123456'
                    && !empty($request['signature']);
            }

            return $request->url() === 'https://api.cloudinary.com/v1_1/mycloud/image/upload';
        });
    }
}
