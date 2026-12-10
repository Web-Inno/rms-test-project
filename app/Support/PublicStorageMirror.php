<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Mirrors files written to the "public" disk into public/storage when
 * symlinks are unavailable (e.g. shared hosting without SSH).
 */
class PublicStorageMirror
{
    public static function sync(string $relativePath): void
    {
        $relativePath = ltrim($relativePath, '/\\');
        if ($relativePath === '' || is_link(public_path('storage'))) {
            return;
        }

        if (! Storage::disk('public')->exists($relativePath)) {
            return;
        }

        $destination = public_path('storage/'.$relativePath);
        $directory = dirname($destination);
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        $contents = Storage::disk('public')->get($relativePath);
        @file_put_contents($destination, $contents);
    }

    public static function delete(?string $relativePath): void
    {
        $relativePath = ltrim((string) $relativePath, '/\\');
        if ($relativePath === '' || is_link(public_path('storage'))) {
            return;
        }

        $destination = public_path('storage/'.$relativePath);
        if (is_file($destination)) {
            @unlink($destination);
        }
    }
}
