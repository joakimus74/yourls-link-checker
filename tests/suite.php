<?php

declare(strict_types=1);

function aic_contrast_ratio(string $foreground, string $background): float
{
    $l1 = aic_relative_luminance($foreground);
    $l2 = aic_relative_luminance($background);
    $lighter = max($l1, $l2);
    $darker = min($l1, $l2);

    return ($lighter + 0.05) / ($darker + 0.05);
}

function aic_relative_luminance(string $hex): float
{
    $rgb = aic_hex_to_rgb($hex);
    $linear = [];
    foreach ($rgb as $channel) {
        $s = $channel / 255;
        $linear[] = $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
    }

    return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

function aic_hex_to_rgb(string $hex): array
{
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return [0, 0, 0];
    }

    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}


define('LC_TESTING', true);

$lcRoot = dirname(__DIR__);
foreach (['store.php', 'guard.php', 'check.php', 'pages.php', 'hooks.php', 'api.php', 'admin.php', 'plugin.php'] as $file) {
    $path = $file === 'plugin.php' ? $lcRoot . '/plugin.php' : $lcRoot . '/includes/' . $file;
    if ($file !== 'plugin.php') {
        require $path;
    }
    $lint = shell_exec('php -l ' . escapeshellarg($path) . ' 2>&1');
    check(is_string($lint) && str_contains($lint, 'No syntax errors'), 'link checker syntax ' . $file);
}
check(is_file($lcRoot . '/bin/check.php'), 'the checker has a command line script');
$_SERVER['REMOTE_ADDR'] = '203.0.113.44';
for ($i = 0; $i < 8; $i++) {
    lc_cron_fail();
}
check(lc_cron_allowed() === false, 'repeated wrong scheduler tokens are rate limited');

$GLOBALS['lc_links'] = [];
$GLOBALS['lc_resolve'] = static function (string $host): array {
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return [$host];
    }

    return $host === '10.1.1.1' ? ['10.1.1.1'] : ['93.184.216.34'];
};
lc_save_settings(['host_gap' => 0, 'fail_threshold' => 2, 'batch' => 2, 'budget' => 30, 'wayback' => false, 'email' => '', 'webhook' => '']);

check(lc_guard_url('ftp://example.com/a')['ok'] === false, 'a non-http address is refused');
check(lc_guard_url('http://127.0.0.1/admin')['ok'] === false, 'a loopback address is refused');
check(lc_guard_url('http://10.1.1.1/secret')['ok'] === false, 'a private address is refused');
check(lc_guard_url('http://example.com/a')['ok'] === true, 'a public address is allowed');
check(lc_classify(['code' => 200]) === 'ok', '200 is ok');
check(lc_classify(['code' => 200, 'redirected' => true]) === 'redirected', 'a different final address is redirected');
check(lc_classify(['code' => 404]) === 'broken' && lc_classify(['code' => 410]) === 'broken', '404 and 410 are broken');
check(lc_classify(['code' => 500]) === 'server', '500 is a server error');
check(lc_classify(['code' => 403]) === 'unverified' && lc_classify(['code' => 429]) === 'unverified', '403 and 429 are could-not-verify, not broken');
check(lc_classify(['error' => 'timeout']) === 'timeout', 'a timeout is not called broken');
check(lc_classify(['error' => 'dns']) === 'dns' && lc_classify(['error' => 'tls']) === 'tls', 'DNS and TLS failures stay separate');

$calls = [];
$GLOBALS['lc_http'] = static function (string $method, string $url) use (&$calls): array {
    $calls[] = $url;
    if (str_contains($url, '/trap')) {
        return ['code' => 302, 'location' => 'http://10.1.1.1/secret'];
    }

    return ['code' => 200];
};
$trapped = lc_check_url('http://example.com/trap');
check($trapped['class'] === 'refused' && !array_filter($calls, static fn (string $url): bool => str_contains($url, '10.1.1.1')), 'a redirect to a private address is refused before it is requested');

$GLOBALS['lc_links'] = [
    ['keyword' => 'a', 'url' => 'http://example.com/a', 'title' => 'A', 'clicks' => 3],
    ['keyword' => 'b', 'url' => 'http://example.com/b', 'title' => 'B', 'clicks' => 1],
    ['keyword' => 'c', 'url' => 'http://example.com/c', 'title' => 'C', 'clicks' => 0],
];
$GLOBALS['lc_http'] = static fn (string $method, string $url): array => ['code' => 404];
$GLOBALS['lc_mail'] = [];
lc_save_settings(['host_gap' => 0, 'fail_threshold' => 2, 'email' => 'links@example.com', 'wayback' => false]);
$first = lc_apply_result('a', lc_check_url('http://example.com/a'));
check($first['status'] === 'retry' && lc_check_row('a')['consecutive'] === 1 && $GLOBALS['lc_mail'] === [], 'one failure is not yet broken and is not mailed');
$second = lc_apply_result('a', lc_check_url('http://example.com/a'));
check($second['status'] === 'broken' && !empty(lc_check_row('a')['pending_notice']), 'the second consecutive 404 is broken');
lc_send_summary();
check(count($GLOBALS['lc_mail']) === 1 && str_contains($GLOBALS['lc_mail'][0]['body'], 'a '), 'a new broken link is included once');
lc_apply_result('a', lc_check_url('http://example.com/a'));
lc_send_summary();
check(count($GLOBALS['lc_mail']) === 1, 'the same broken link is not mailed again');

$GLOBALS['lc_http'] = static fn (string $method, string $url): array => ['code' => 200];
lc_save_settings(['batch' => 1, 'budget' => 30, 'host_gap' => 0, 'wayback' => false]);
$step = lc_run_batch();
check($step['done'] === false && $step['checked'] === 1 && lc_settings()['cursor'] === 1, 'a batch stops and remembers where it stopped');
lc_run_batch();
$done = lc_run_batch();
check($done['done'] === true && lc_settings()['cursor'] === 0, 'later batches resume and then finish');

$data = lc_data();
$data['hosts'] = [];
lc_save($data);
lc_save_settings(['host_gap' => 1, 'batch' => 5, 'budget' => 8, 'max_redirects' => 5, 'wayback' => false, 'email' => '']);
$GLOBALS['lc_http'] = static function (string $method, string $url): array {
    if ($url === 'https://blog.yourls.org/') {
        return ['code' => 301, 'location' => 'https://yourls.org/blog/'];
    }
    if ($url === 'https://yourls.org/blog/') {
        return ['code' => 301, 'location' => 'https://yourls.org/blog'];
    }

    return ['code' => 200];
};
$followed = lc_check_url('https://blog.yourls.org/');
check($followed['error'] !== 'rate' && $followed['class'] === 'redirected' && $followed['final_url'] === 'https://yourls.org/blog', 'a same-host redirect is followed inside one check');
$GLOBALS['lc_links'] = [
    ['keyword' => 'yourlsblog', 'url' => 'https://blog.yourls.org/', 'title' => 'Blog', 'clicks' => 1],
];
$data = lc_data();
$data['hosts'] = [];
$data['settings']['cursor'] = 0;
lc_save($data);
$finished = lc_run_batch();
check($finished['checked'] === 1 && $finished['done'] === true && $finished['remaining'] === 0, 'a same-host redirect does not stall the run');

$GLOBALS['lc_now'] = time();
$data = lc_data();
$data['hosts'] = ['example.com' => $GLOBALS['lc_now']];
$data['settings']['cursor'] = 0;
lc_save($data);
lc_save_settings(['host_gap' => 30, 'batch' => 5, 'budget' => 2, 'wayback' => false]);
$GLOBALS['lc_links'] = [
    ['keyword' => 'busy', 'url' => 'http://example.com/busy', 'title' => 'Busy', 'clicks' => 0],
    ['keyword' => 'next', 'url' => 'http://other.example/next', 'title' => 'Next', 'clicks' => 0],
];
$GLOBALS['lc_http'] = static fn (string $method, string $url): array => ['code' => 200];
$deferred = lc_run_batch();
check($deferred['checked'] === 1 && $deferred['done'] === true && lc_check_row('busy')['last_checked'] === 0, 'a link that cannot wait out the host gap is deferred instead of freezing the run');
unset($GLOBALS['lc_now']);

$admin = lc_render_admin([
    'lang' => 'sv',
    'action' => 'plugins.php?page=link-checker',
    'nonce' => 'nonce',
    'settings' => lc_settings(),
    'rows' => [['keyword' => 'a', 'title' => 'A', 'url' => 'http://example.com/a', 'final_url' => '', 'clicks' => 3, 'status' => 'broken', 'last_checked' => 1700000000, 'permanent' => false]],
    'sort' => 'keyword',
    'dir' => 'asc',
    'filter' => 'broken',
    'errors' => [],
    'new_token' => '',
]);
check(str_contains($admin, 'lang="sv"') && str_contains($admin, 'Trasig') && str_contains($admin, 'for="lc-filter"') && str_contains($admin, '<h1'), 'the Swedish admin page lists a broken link');
check(str_contains(lc_t('token_help', 'en'), 'https://example.com/s/yourls-loader.php?lc=cron&token=') && str_contains(lc_t('token_help', 'en'), 'done is false') && str_contains(lc_t('token_help', 'sv'), 'yourls-loader.php?lc=cron'), 'the scheduler help uses yourls-loader.php and says to repeat while done is false');
check(!str_contains($admin, 'secret-token'), 'the admin page does not invent a scheduler token');
$csv = lc_csv([['status' => 'broken', 'keyword' => '=cmd', 'title' => 'A', 'url' => 'http://example.com/a', 'final_url' => '', 'clicks' => 1, 'last_checked' => 0]]);
check(str_contains($csv, "'=cmd"), 'a CSV cell cannot start a formula');
$brokenPage = lc_render_broken(['lang' => 'sv', 'archive_url' => 'https://web.archive.org/web/2020/http://example.com/a', 'home' => 'https://links.example/']);
$missingPage = lc_render_missing(['lang' => 'sv', 'home' => 'https://links.example/']);
check(str_contains($brokenPage, 'lang="sv"') && str_contains($brokenPage, 'fungerar inte') && str_contains($brokenPage, 'web.archive.org') && str_contains($brokenPage, 'Till förstasidan'), 'the broken-link page explains the failure and offers an archive');
check(str_contains($missingPage, 'finns inte') && str_contains($missingPage, 'https://links.example/'), 'the unknown-keyword page links to the front page');
check(function_exists('aic_contrast_ratio') && aic_contrast_ratio('#1a1a1a', '#ffffff') >= 7 && aic_contrast_ratio('#ffffff', '#0a2f66') >= 7, 'the link checker colours meet 7:1');

$port = 43161;
$process = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/link-mock.php'],
    [1 => ['file', sys_get_temp_dir() . '/lc-mock.log', 'w'], 2 => ['file', sys_get_temp_dir() . '/lc-mock.err', 'w']],
    $pipes,
    dirname(__DIR__)
);
$ready = false;
for ($i = 0; $i < 30; $i++) {
    $socket = @fsockopen('127.0.0.1', $port, $errno, $error, 0.2);
    if (is_resource($socket)) {
        fclose($socket);
        $ready = true;
        break;
    }
    usleep(100000);
}
check($ready, 'the mock link server started');
if ($ready) {
    unset($GLOBALS['lc_http']);
    lc_save_settings(['timeout' => 1, 'host_gap' => 0, 'max_redirects' => 5, 'wayback' => false]);
    $base = 'http://127.0.0.1:' . $port;
    $cases = [
        '/ok' => 'ok',
        '/missing' => 'broken',
        '/gone' => 'broken',
        '/move' => 'redirected',
        '/err' => 'server',
        '/nope' => 'unverified',
        '/trap' => 'refused',
    ];
    foreach ($cases as $path => $expect) {
        $result = lc_check_url($base . $path, true);
        check($result['class'] === $expect, 'mock ' . $path . ' is ' . $expect . ' (' . $result['class'] . ')');
    }
    check(lc_check_url($base . '/move', true)['permanent'] === true, 'a 301 is a permanent redirect');
    $slow = lc_check_url($base . '/slow', true);
    check($slow['class'] === 'timeout', 'a slow server is a timeout (' . $slow['class'] . ')');
}
if (is_resource($process)) {
    proc_terminate($process);
    proc_close($process);
}
