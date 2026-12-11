<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class PublicMediaStorage
{
    /**
     * Allowed top-level public storage directories managed by the application.
     *
     * @var list<string>
     */
    private const ALLOWED_DIRECTORIES = [
        'avatars',
        'destinations',
    ];

    /**
     * Validate that a stored relative path points strictly to a single image file
     * directly inside an allowed public storage directory without traversal segments.
     */
    public static function isSafePath(?string $path, string $directory): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $normalizedDir = trim($directory, '/');

        if (! in_array($normalizedDir, self::ALLOWED_DIRECTORIES, true)) {
            return false;
        }

        if (str_contains($path, "\0") || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }

        $prefix = $normalizedDir.'/';

        if (! str_starts_with($path, $prefix)) {
            return false;
        }

        $filename = substr($path, strlen($prefix));

        if ($filename === '' || str_contains($filename, '/') || $filename !== basename($path)) {
            return false;
        }

        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp)$/i', $filename) === 1;
    }

    /**
     * Safely delete an existing image file from the public disk after validating
     * its path format, disk existence, and canonical directory containment.
     */
    public static function deleteIfExists(?string $path, string $directory): bool
    {
        if (! self::isSafePath($path, $directory)) {
            return false;
        }

        /** @var string $path */
        $normalizedDir = trim($directory, '/');
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return false;
        }

        $baseDir = realpath($disk->path($normalizedDir));
        $targetPath = realpath($disk->path($path));

        if ($baseDir === false || $targetPath === false) {
            return false;
        }

        if (! str_starts_with($targetPath, $baseDir.DIRECTORY_SEPARATOR) || ! is_file($targetPath)) {
            return false;
        }

        return $disk->delete($path);
    }
}
