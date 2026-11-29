<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('LC_TESTING')) {
    http_response_code(403);
    exit;
}

function lc_dispatch(): void
{
    if ((string) ($_GET['lc'] ?? '') !== 'cron') {
        return;
    }
    $token = (string) ($_GET['token'] ?? '');
    $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if (str_starts_with($header, 'Bearer ')) {
        $token = substr($header, 7);
    }
    if (!lc_cron_allowed()) {
        http_response_code(429);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => false]);
        exit;
    }
    if (!lc_token_ok($token)) {
        lc_cron_fail();
        http_response_code(lc_settings()['token_hash'] === '' && !defined('YOURLS_LINK_CHECK_TOKEN') && !getenv('YOURLS_LINK_CHECK_TOKEN') ? 404 : 403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false]);
        exit;
    }
    $started = microtime(true);
    $checked = 0;
    $result = ['checked' => 0, 'done' => true, 'remaining' => 0];
    do {
        $result = lc_run_batch();
        $checked += (int) $result['checked'];
    } while (empty($result['done']) && (int) $result['checked'] > 0 && microtime(true) - $started < 20);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => true, 'checked' => $checked, 'done' => (bool) $result['done'], 'remaining' => (int) $result['remaining']]);
    exit;
}

function lc_on_admin_head(mixed $context = ''): void
{
    if (is_array($context)) {
        $context = (string) ($context[0] ?? '');
    }
    if (in_array((string) $context, ['index', 'tools', 'plugins'], true)) {
        lc_maybe_pseudo_cron();
    }
}

function lc_on_pre_redirect(mixed $location, mixed $code = 301): void
{
    if (is_array($location)) {
        $code = $location[1] ?? $code;
        $location = $location[0] ?? '';
    }
    if (!lc_settings()['visitor_broken'] || !is_string($location)) {
        return;
    }
    $keyword = lc_current_keyword();
    if ($keyword === '') {
        return;
    }
    $row = lc_check_row($keyword);
    if (!empty($row['ignored']) || ($row['status'] ?? '') !== 'broken') {
        return;
    }
    lc_send_page(lc_render_broken([
        'lang' => lc_lang(),
        'archive_url' => (string) ($row['archive_url'] ?? ''),
        'home' => lc_home(),
    ]));
}

function lc_on_unknown(mixed $keyword): void
{
    if (is_array($keyword)) {
        $keyword = $keyword[0] ?? '';
    }
    $mode = (string) lc_settings()['unknown'];
    if ($mode === 'default') {
        return;
    }
    if ($mode === 'front') {
        if (!headers_sent()) {
            header('Location: ' . lc_home(), true, 302);
            header('Cache-Control: no-store');
        }
        exit;
    }
    lc_send_page(lc_render_missing(['lang' => lc_lang(), 'home' => lc_home()]));
}

function lc_home(): string
{
    return defined('YOURLS_SITE') ? (string) YOURLS_SITE : '/';
}

function lc_current_keyword(): string
{
    if (isset($GLOBALS['keyword']) && is_string($GLOBALS['keyword'])) {
        return $GLOBALS['keyword'];
    }

    return '';
}

function lc_send_page(string $html): void
{
    if (!headers_sent()) {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    }
    echo $html;
    exit;
}

/**
 * @param array<string, mixed> $cells
 * @return array<string, mixed>
 */
function lc_filter_cells(mixed $cells, mixed $keyword = ''): mixed
{
    if (!is_array($cells) || !is_string($keyword)) {
        return $cells;
    }
    $status = (string) lc_check_row($keyword)['status'];
    $cells['check'] = [
        'template' => '%badge%',
        'badge' => lc_badge($status),
    ];

    return $cells;
}

/**
 * @param array<string, string> $cells
 * @return array<string, string>
 */
function lc_filter_head(mixed $cells): mixed
{
    if (!is_array($cells)) {
        return $cells;
    }
    $cells['check'] = lc_t('status');

    return $cells;
}
