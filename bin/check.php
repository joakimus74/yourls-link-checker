<?php

declare(strict_types=1);

$root = $argv[1] ?? (getenv('YOURLS_ROOT') ?: '');
if ($root === '' || !is_file($root . '/includes/load-yourls.php')) {
    fwrite(STDERR, "Usage: php check.php /path/to/yourls\n");
    exit(1);
}
require $root . '/includes/load-yourls.php';
if (!function_exists('lc_run_batch')) {
    fwrite(STDERR, "Activate the Link check plugin first.\n");
    exit(1);
}
$checked = 0;
do {
    $result = lc_run_batch();
    $checked += (int) $result['checked'];
    if (!empty($result['done'])) {
        break;
    }
    if ((int) $result['checked'] === 0) {
        sleep(1);
    }
} while (true);
fwrite(STDOUT, "Checked {$checked} links.\n");
