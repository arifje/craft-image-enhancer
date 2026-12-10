<?php

declare(strict_types=1);

// Default Enhance prompt checks.
// Run: php tests/enhance-prompt.php

use arjanbrinkman\craftimageenhancer\models\Settings;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/../vendor/craftcms/cms/src/Craft.php';

$checks = 0;
$check = static function(bool $valid, string $label) use (&$checks): void {
    if (!$valid) {
        throw new RuntimeException('Enhance prompt check failed: ' . $label);
    }
    $checks++;
};

$default = Settings::DEFAULT_CREATIVE_ENHANCEMENT_PROMPT;

// The default Enhance removes overlays that are not part of the scene, but keeps in-scene text.
foreach (['captions', 'subtitles', 'watermarks', 'logos', 'lower thirds', 'interface elements'] as $overlay) {
    $check(str_contains($default, $overlay), 'the default prompt removes ' . $overlay);
}
$check(str_contains($default, 'Keep text and logos that physically exist in the scene'), 'in-scene text and logos are kept');
$check(str_contains($default, 'Apart from removing overlays'), 'the preserve rule makes room for the overlay removal');
$check(!str_contains($default, '—'), 'the default prompt uses no em dashes');

// A fresh install and every stored copy of an earlier default use the current default.
$settings = new Settings();
$check($settings->getEffectiveCreativeEnhancementPrompt() === $default, 'a new install uses the current default');
foreach ([
    'empty' => '',
    'previous default' => Settings::PREVIOUS_CREATIVE_ENHANCEMENT_PROMPT,
    'previous default with CRLF' => str_replace("\n", "\r\n", Settings::PREVIOUS_CREATIVE_ENHANCEMENT_PROMPT),
    'legacy default' => Settings::LEGACY_CREATIVE_ENHANCEMENT_PROMPT,
    'JSON default' => Settings::JSON_CREATIVE_ENHANCEMENT_PROMPT,
] as $label => $stored) {
    $settings->creativeEnhancementPrompt = $stored;
    $check($settings->getEffectiveCreativeEnhancementPrompt() === $default, 'a stored ' . $label . ' upgrades to the current default');
}

// A prompt the site wrote itself is never replaced.
$settings->creativeEnhancementPrompt = 'Make it sharper, keep everything else.';
$check($settings->getEffectiveCreativeEnhancementPrompt() === 'Make it sharper, keep everything else.', 'a custom prompt is kept');
$check(str_starts_with($settings->getCreativeEnhancementPromptForRequest(), 'Make it sharper'), 'the request prompt starts with the custom prompt');

echo "Passed {$checks} enhance prompt checks.\n";
