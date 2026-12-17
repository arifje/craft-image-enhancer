<?php

namespace arjanbrinkman\craftimageenhancer\helpers;

use Craft;
use craft\elements\Asset;
use craft\image\Raster;
use RuntimeException;

/** Resolves an accepted editor result without replacing the original asset. */
class EditorSource
{
    // Public Methods
    // =========================================================================

    /** Metadata-only check, including during status polling. */
    public static function supports(?Asset $asset): bool
    {
        if (!$asset || $asset->kind !== Asset::KIND_IMAGE) {
            return false;
        }
        $mime = $asset->getMimeType();

        return $mime === 'image/jpg' || in_array($mime, ImageHelper::SOURCE_TYPES, true);
    }

    /** Check the original after authorization, before opening or replacing it. */
    public static function webpError(Asset $asset): ?string
    {
        if ($asset->getMimeType() !== 'image/webp') {
            return null;
        }
        if (!Craft::$app->getImages()->getSupportsWebP()) {
            return 'WebP processing is unavailable on this server. Use a JPEG or PNG image.';
        }

        try {
            $stream = $asset->getStream();
            try {
                return ImageHelper::webpError((string) stream_get_contents($stream, 21));
            } finally {
                fclose($stream);
            }
        } catch (\Throwable $e) {
            Craft::warning('ImageEnhancer: Could not read WebP asset ' . $asset->id . ' (' . get_class($e) . ').', __METHOD__);
            return 'Could not read the WebP image.';
        }
    }

    /**
     * Workers use PNG for still WebP inputs and previews. The caller deletes the returned file.
     *
     * @throws RuntimeException
     */
    public static function workingCopy(Asset $source): string
    {
        $path = FileHelper::copyAssetToTemp($source);
        if ($source->getMimeType() !== 'image/webp') {
            return $path;
        }

        try {
            $error = ImageHelper::webpError((string) file_get_contents($path, false, null, 0, 21));
            if ($error !== null) {
                throw new RuntimeException($error);
            }
            $info = ImageHelper::getImageInfo($path);
            if (EditorImageHelper::validate($info, (int) filesize($path), (int) $source->width, (int) $source->height, 'image/webp') !== null) {
                throw new RuntimeException('The WebP source is invalid or exceeds the editor limits.');
            }
            return self::convertCopy($path, 'png');
        } finally {
            FileHelper::delete($path);
        }
    }

    /**
     * Encode the validated PNG composite or preview before passing it to Craft for replacement.
     * The caller owns the returned path. The original temporary copy is removed on success.
     */
    public static function webpReplacement(string $png): string
    {
        $path = self::convertCopy($png, 'webp');
        FileHelper::delete($png);

        return $path;
    }

    /**
     * Only the owner of a completed operation may reuse its preview, for the same original.
     * Repeated in the worker so expiration or lost access cannot silently revert to the original.
     *
     * @throws RuntimeException
     */
    public static function resolve(Asset $original, int $userId, ?string $sourceToken): Asset
    {
        if ($sourceToken === null || $sourceToken === '') {
            return $original;
        }

        $status = JobStatus::get($sourceToken);
        if (!self::isOwnedSource($status, (int) $original->id, $userId)) {
            throw new RuntimeException('This editor result expired or is unavailable. Undo to an earlier image or download your edits before reopening.');
        }

        $preview = Craft::$app->getAssets()->getAssetById((int) $status['previewId']);
        $user = Craft::$app->getUsers()->getUserById($userId);
        if (!$preview || !$user || !$preview->canView($user)) {
            throw new RuntimeException('The editor source image is no longer available. Download your edits before reopening.');
        }

        return $preview;
    }

    /** Checks the complete source binding before resolving any asset ID. */
    public static function isOwnedSource(?array $status, int $assetId, int $userId): bool
    {
        return $status !== null &&
            $assetId > 0 && $userId > 0 &&
            ($status['status'] ?? null) === 'complete' &&
            (int) ($status['assetId'] ?? 0) === $assetId &&
            (int) ($status['userId'] ?? 0) === $userId &&
            (int) ($status['previewId'] ?? 0) > 0 &&
            (int) $status['previewId'] !== $assetId;
    }

    // Private Methods
    // =========================================================================

    /** Use Craft's configured driver and check the encoded bytes before handing off the file. */
    private static function convertCopy(string $path, string $format): string
    {
        $target = FileHelper::createTempPath($format);
        try {
            $image = Craft::$app->getImages()->loadImage($path);
            if ($format === 'webp' && $image instanceof Raster) {
                $image->setQuality(95);
            }
            if (!$image->saveAs($target) ||
                ImageHelper::validateImageInfo(ImageHelper::getImageInfo($target), 'image/' . $format) !== null) {
                throw new RuntimeException('Invalid converted image.');
            }
            return $target;
        } catch (\Throwable $e) {
            FileHelper::delete($target);
            throw new RuntimeException('Could not convert the image to ' . strtoupper($format) . '.', 0, $e);
        }
    }
}
