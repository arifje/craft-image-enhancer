<?php

namespace arjanbrinkman\craftimageenhancer\helpers;

/**
 * Finds storage folders the running process may not write in.
 *
 * The usual cause is a queue worker that runs as another system user than the website:
 * the website made the folder for itself only, and the worker cannot write there.
 */
final class StorageAccess
{
    // Public Methods
    // =========================================================================

    /**
     * Returns the first folder that cannot be written, or null when all can.
     *
     * A folder that does not exist yet is judged by its nearest existing parent,
     * because that is where it would be created.
     */
    public static function blocked(string ...$directories): ?string
    {
        foreach ($directories as $directory) {
            $existing = rtrim($directory, '/\\');
            while ($existing !== '' && !is_dir($existing)) {
                $parent = dirname($existing);
                if ($parent === $existing) {
                    break;
                }
                $existing = $parent;
            }
            if (!is_dir($existing) || !is_writable($existing) || !is_executable($existing)) {
                return $existing;
            }
        }

        return null;
    }

    /**
     * Returns the message for a blocked folder, with the path shown from the storage folder on.
     */
    public static function message(string $directory, string $storagePath, ?string $processUser = null): string
    {
        $storagePath = rtrim($storagePath, '/\\');
        $shown = str_starts_with($directory, $storagePath)
            ? 'storage' . str_replace('\\', '/', substr($directory, strlen($storagePath)))
            : 'the storage folder';

        return 'The image could not be processed because this process may not write in ' . $shown . '. ' .
            ($processUser !== null && $processUser !== '' ? 'It runs as system user "' . $processUser . '". ' : '') .
            'The queue probably runs as another system user than the website. Run the queue as the website\'s user, ' .
            'or make that folder writable for both, then submit the image operation again. No provider request was made.';
    }

    /**
     * Returns the name of the system user this process runs as, when the server can tell.
     */
    public static function processUser(): ?string
    {
        if (!function_exists('posix_geteuid') || !function_exists('posix_getpwuid')) {
            return null;
        }
        $info = posix_getpwuid(posix_geteuid());

        return is_array($info) ? ($info['name'] ?? null) : null;
    }
}
