<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves uploaded pictures. The file type is read from the picture itself, never
 * from its name, and the stored name is random, so an upload can never become a
 * script on the server. SVG is refused because it can carry scripts.
 */
class ImageStore
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'];

    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    public function put(UploadedFile $file, string $folder): string
    {
        $info = @getimagesize($file->getRealPath());
        $extension = self::TYPES[$info[2] ?? 0] ?? null;
        if ($extension === null) {
            throw ValidationException::withMessages(['image' => 'Upload a JPG, PNG or WebP picture.']);
        }

        return $file->storeAs($folder, Str::random(40).'.'.$extension, 'public');
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
