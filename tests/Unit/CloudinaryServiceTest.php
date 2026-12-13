<?php

use App\Services\CloudinaryService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

it('reports configured only when all cloudinary credentials are present', function () {
    $service = new CloudinaryService;

    config()->set('services.cloudinary', [
        'cloud_name' => null,
        'api_key' => null,
        'api_secret' => null,
    ]);
    expect($service->isConfigured())->toBeFalse();

    config()->set('services.cloudinary', [
        'cloud_name' => 'demo',
        'api_key' => '123456',
        'api_secret' => 'secret',
    ]);
    expect($service->isConfigured())->toBeTrue();

    config()->set('services.cloudinary', [
        'cloud_name' => 'demo',
        'api_key' => null,
        'api_secret' => null,
        'upload_preset' => 'unsigned_preset',
    ]);
    expect($service->isConfigured())->toBeTrue();
});

it('uploads raw bytes using unsigned upload_preset when api secret is absent', function () {
    config()->set('services.cloudinary', [
        'cloud_name' => 'demo',
        'api_key' => null,
        'api_secret' => null,
        'upload_preset' => 'unsigned_preset',
    ]);

    Http::fake([
        'https://api.cloudinary.com/v1_1/demo/auto/upload' => Http::response([
            'secure_url' => 'https://res.cloudinary.com/demo/image/upload/v123/addons/item.webp',
        ], 200),
    ]);

    $url = (new CloudinaryService)->uploadRaw('fake-bytes', 'item.webp', 'addons');

    expect($url)->toBe('https://res.cloudinary.com/demo/image/upload/v123/addons/item.webp');
    Http::assertSent(fn ($request) => $request->url() === 'https://api.cloudinary.com/v1_1/demo/auto/upload');
});

it('uploads raw bytes to cloudinary and returns secure_url', function () {
    config()->set('services.cloudinary', [
        'cloud_name' => 'demo',
        'api_key' => '123456',
        'api_secret' => 'secret',
    ]);

    Http::fake([
        'https://api.cloudinary.com/v1_1/demo/auto/upload' => Http::response([
            'secure_url' => 'https://res.cloudinary.com/demo/image/upload/v123/banners/test.webp',
        ], 200),
    ]);

    $url = (new CloudinaryService)->uploadRaw('fake-image-bytes', 'test.webp', 'banners');

    expect($url)->toBe('https://res.cloudinary.com/demo/image/upload/v123/banners/test.webp');
    Http::assertSent(fn ($request) => $request->url() === 'https://api.cloudinary.com/v1_1/demo/auto/upload');
});

it('deletes a cloudinary asset by extracting public_id from url', function () {
    config()->set('services.cloudinary', [
        'cloud_name' => 'demo',
        'api_key' => '123456',
        'api_secret' => 'secret',
    ]);

    Http::fake([
        'https://api.cloudinary.com/v1_1/demo/image/destroy' => Http::response(['result' => 'ok'], 200),
    ]);

    $deleted = (new CloudinaryService)->deleteByUrl(
        'https://res.cloudinary.com/demo/image/upload/v1700000000/banners/sample.webp'
    );

    expect($deleted)->toBeTrue();
    Http::assertSent(fn ($request) => $request->url() === 'https://api.cloudinary.com/v1_1/demo/image/destroy'
        && $request['public_id'] === 'banners/sample');
});
