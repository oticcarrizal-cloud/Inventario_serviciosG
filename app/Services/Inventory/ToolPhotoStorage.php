<?php

namespace App\Services\Inventory;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ToolPhotoStorage
{
    public function store(UploadedFile $file): string
    {
        $extension = strtolower($file->extension());
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? $extension : 'jpg';

        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            $path = 'tools/'.Str::uuid().'.'.$extension;
            Storage::disk('private')->put($path, file_get_contents($file->getRealPath()));

            return $path;
        }

        $image = match ($file->getMimeType()) {
            'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()),
            'image/png' => @imagecreatefrompng($file->getRealPath()),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
            default => false,
        };
        if (! $image) {
            throw ValidationException::withMessages(['photo' => 'No se pudo procesar la fotografía.']);
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 1400 / max($width, $height));
        if ($scale < 1) {
            $resized = imagecreatetruecolor((int) ($width * $scale), (int) ($height * $scale));
            imagecopyresampled($resized, $image, 0, 0, 0, 0, imagesx($resized), imagesy($resized), $width, $height);
            imagedestroy($image);
            $image = $resized;
        }
        ob_start();
        imagewebp($image, null, 76);
        $contents = ob_get_clean();
        imagedestroy($image);
        $path = 'tools/'.Str::uuid().'.webp';
        Storage::disk('private')->put($path, $contents);

        return $path;
    }
}
