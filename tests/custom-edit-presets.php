<?php

declare(strict_types=1);

// Quick action preset checks for the control panel.
// Run: php tests/custom-edit-presets.php

use arjanbrinkman\craftimageenhancer\models\Settings;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/../vendor/craftcms/cms/src/Craft.php';

$checks = 0;
$check = static function(bool $valid, string $label) use (&$checks): void {
    if (!$valid) {
        throw new RuntimeException('Quick action preset check failed: ' . $label);
    }
    $checks++;
};

$presets = Settings::customEditPresetOptions();
$check(count($presets) >= 6, 'there are at least six presets');

$values = array_column($presets, 'value');
$check(count($values) === count(array_unique($values)), 'preset values are unique');
$check(count(array_column($presets, 'label')) === count(array_unique(array_column($presets, 'label'))), 'preset labels are unique');

foreach ($presets as $preset) {
    $check(preg_match('/^[a-z0-9-]+$/', $preset['value']) === 1, $preset['value'] . ' is a kebab-case key');
    $check(trim($preset['label']) !== '' && mb_strlen($preset['label']) <= 30, $preset['value'] . ' has a short label');
    $check(trim($preset['prompt']) !== '' && mb_strlen($preset['prompt']) <= 400, $preset['value'] . ' has a concise prompt');
    $check(!str_contains($preset['label'], '—') && !str_contains($preset['prompt'], '—'), $preset['value'] . ' uses no em dashes');
}

foreach (['remove-logos', 'remove-text', 'remove-screenshot-ui', 'remove-background-people'] as $required) {
    $check(in_array($required, $values, true), $required . ' is offered');
}

// Every quick action selected at once must stay within the 4000-character limit the controller enforces.
$combined = implode("\n", array_column($presets, 'prompt'));
$check(mb_strlen($combined) <= 4000, 'all quick actions combined fit the instruction limit');

echo "Passed {$checks} quick action preset checks.\n";
