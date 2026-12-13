<?php

namespace App\trait;

use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

trait image
{
    // This Trait About Image

    public function upload(Request $request, $fileName, $directory)
    {
        if ($request->hasFile($fileName)) {
            $file = $request->file($fileName);
            $cloudinary = app(CloudinaryService::class);
            if ($cloudinary->isConfigured()) {
                return $cloudinary->uploadFile($file, $directory);
            }

            return $file->store($directory, 'public');
        }

        return null;
    }

    public function uploadFile_v2($file, $directory)
    {
        if ($file) {
            $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $newFileName = $name.'_'.time().'.webp';

            $manager = new ImageManager(new Driver);
            $image = $manager->decode($file);
            $encodedImage = $image->encode(new WebpEncoder(quality: 80));

            $cloudinary = app(CloudinaryService::class);
            if ($cloudinary->isConfigured()) {
                return $cloudinary->uploadRaw((string) $encodedImage, $newFileName, $directory);
            }

            Storage::disk('public')->put($directory.'/'.$newFileName, $encodedImage);

            return $directory.'/'.$newFileName;
        }

        return null;
    }

    public function upload_image(Request $request, $fileName, $directory)
    {
        if ($request->hasFile($fileName)) {
            return $this->uploadFile_v2($request->file($fileName), $directory);
        }

        return null;
    }

    public function update_image_v2(Request $request, $old_image_path, $fileName, $directory)
    {
        if ($request->hasFile($fileName)) {
            $newImagePath = $this->upload_image($request, $fileName, $directory);

            if ($newImagePath && $old_image_path) {
                $this->deleteImage($old_image_path);
            }

            return $newImagePath;
        }

        return null;
    }

    public function update_image(Request $request, $old_image_path, $fileName, $directory)
    {
        if ($request->hasFile($fileName)) {
            $imagePath = $this->upload($request, $fileName, $directory);
            if ($old_image_path) {
                $this->deleteImage($old_image_path);
            }

            return $imagePath;
        }

        return null;
    }

    public function uploadFile($file, $directory)
    {
        if ($file) {
            $cloudinary = app(CloudinaryService::class);
            if ($cloudinary->isConfigured()) {
                return $cloudinary->uploadFile($file, $directory);
            }

            return $file->store($directory, 'public');
        }

        return null;
    }

    public function upload_array_of_file(Request $request, $fileName, $directory)
    {
        if ($request->hasFile($fileName)) {
            $uploadedPaths = [];
            foreach ($request->file($fileName) as $file) {
                $uploadedPaths[] = $this->uploadFile($file, $directory);
            }

            return $uploadedPaths;
        }

        return null;
    }

    public function deleteImage($imagePath)
    {
        if (! $imagePath) {
            return;
        }

        $cloudinary = app(CloudinaryService::class);
        if (str_contains($imagePath, 'res.cloudinary.com')) {
            $cloudinary->deleteByUrl($imagePath);

            return;
        }

        if (Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }
}
