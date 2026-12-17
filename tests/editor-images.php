<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use arjanbrinkman\craftimageenhancer\helpers\AssetHelper;
use arjanbrinkman\craftimageenhancer\helpers\EditorImageHelper;
use arjanbrinkman\craftimageenhancer\helpers\EditorSource;
use arjanbrinkman\craftimageenhancer\helpers\ImageHelper;
use craft\elements\Asset;

$checks = 0;
$validate = static function(?array $info, int $bytes = 1000, string $mime = 'image/png'): ?string {
    return EditorImageHelper::validate($info, $bytes, 1200, 800, $mime);
};
$info = ['width' => 1200, 'height' => 800, 'mime' => 'image/png'];
// Use Craft's real filename and MIME accessors without booting a site or database.
$asset = new class extends Asset {
    public function init(): void {}
    public function behaviors(): array { return []; }
};
$asset->kind = Asset::KIND_IMAGE;
$asset->setFilename('card.jpg.webp');
$asset->setMimeType('image/webp');
$working = AssetHelper::processingAsset($asset);
$unsupported = clone $asset;
$unsupported->setMimeType('image/gif');
$extended = "RIFF\x22\0\0\0WEBPVP8X\x0a\0\0\0";
foreach ([
    EditorSource::supports($asset),
    EditorSource::supports($working),
    !EditorSource::supports($unsupported),
    !EditorSource::supports(null),
    $working->getFilename() === 'card.jpg.png' && $working->getMimeType() === 'image/png',
    $asset->getFilename() === 'card.jpg.webp' && $asset->getMimeType() === 'image/webp',
    ImageHelper::webpError($extended . "\x10") === null,
    ImageHelper::webpError($extended . "\x12") !== null,
    ImageHelper::webpError('RIFF') !== null,
    $validate(array_merge($info, ['mime' => 'image/webp']), 1000, 'image/webp') === null,
    $validate(array_merge($info, ['mime' => 'image/jpeg']), 1000, $working->getMimeType()) !== null,
    $validate($info) === null,
    $validate(['width' => 800, 'height' => 1200, 'mime' => 'image/png']) === null,
    $validate(null) !== null,
    $validate($info, 0) !== null,
    $validate($info, EditorImageHelper::MAX_BYTES + 1) !== null,
    $validate($info, 1000, 'image/jpeg') !== null,
    $validate(array_merge($info, ['mime' => 'image/svg+xml'])) !== null,
    $validate(array_merge($info, ['width' => 0])) !== null,
    $validate(array_merge($info, ['width' => 1201])) !== null,
    $validate(array_merge($info, ['width' => 9000])) !== null,
    $validate(array_merge($info, ['width' => 6000, 'height' => 6000])) !== null,
    $validate(array_merge($info, ['mime' => 'image/jpeg']), 1000, 'image/jpg') === null,
    EditorImageHelper::validate(['width' => 600, 'height' => 600, 'mime' => 'image/png'], 1000, 1200, 800, 'image/png', true) === null,
    EditorImageHelper::validate(['width' => 63, 'height' => 200, 'mime' => 'image/png'], 1000, 1200, 800, 'image/png', true) !== null,
    EditorImageHelper::validate(['width' => 2000, 'height' => 100, 'mime' => 'image/png'], 1000, 1200, 800, 'image/png', true) !== null,
    EditorImageHelper::validate(['width' => 6000, 'height' => 6000, 'mime' => 'image/png'], 1000, 1200, 800, 'image/png', true) !== null,
    EditorImageHelper::validate(['width' => 600, 'height' => 600, 'mime' => 'image/jpeg'], 1000, 1200, 800, 'image/png', true) !== null,
] as $valid) {
    if (!$valid) throw new RuntimeException('Editor image validation failed at check ' . ($checks + 1));
    $checks++;
}
echo "Passed {$checks} editor upload validation checks.\n";
