<?php

/** Unwritable storage folders are named clearly, without a Craft application. */
require __DIR__ . '/../vendor/autoload.php';
use arjanbrinkman\craftimageenhancer\helpers\StorageAccess;

$failures = 0;
$check = function($name, $ok) use (&$failures) {
    echo($ok ? 'ok ' : 'FAIL ') . $name . PHP_EOL;
    $failures += !$ok;
};
$root = sys_get_temp_dir() . '/ie-storage-' . bin2hex(random_bytes(6));
mkdir($root . '/open/mcp', 0700, true);
mkdir($root . '/closed', 0500, true);
$check('writable folder passes', StorageAccess::blocked($root . '/open/mcp') === null);
$check('folder that does not exist yet is judged by its parent', StorageAccess::blocked($root . '/open/mcp/abc/def') === null);
if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
    echo 'skip closed-folder checks: root may write everywhere' . PHP_EOL;
} else {
    $check('closed folder is reported', StorageAccess::blocked($root . '/open', $root . '/closed/mcp/abc') === $root . '/closed');
    $check('first blocked folder wins', StorageAccess::blocked($root . '/closed', $root . '/open') === $root . '/closed');
}
$text = StorageAccess::message($root . '/closed', $root, 'deploy');
$check('message names the folder from storage on', str_contains($text, 'write in storage/closed.') && !str_contains($text, $root));
$check('message names the process user and the fix', str_contains($text, '"deploy"') && str_contains($text, 'another system user') && str_contains($text, 'No provider request was made'));
$check('folder outside storage is not shown', !str_contains(StorageAccess::message('/etc/secret', $root), '/etc/secret'));
$check('message works without a process user', !str_contains(StorageAccess::message($root . '/closed', $root), 'system user "'));
chmod($root . '/closed', 0700);
rmdir($root . '/closed'); rmdir($root . '/open/mcp'); rmdir($root . '/open'); rmdir($root);
exit($failures ? 1 : 0);
