<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('LC_TESTING')) {
    http_response_code(403);
    exit;
}

function lc_option(string $name, mixed $default = null): mixed
{
    if (!function_exists('yourls_get_option')) {
        return $default;
    }
    $value = yourls_get_option($name);

    return $value === false || $value === null ? $default : $value;
}

function lc_set_option(string $name, mixed $value): void
{
    if (!function_exists('yourls_get_option')) {
        return;
    }
    if (yourls_get_option($name) === false) {
        yourls_add_option($name, $value);
        return;
    }
    yourls_update_option($name, $value);
}

/**
 * @return array<string, mixed>
 */
function lc_data(): array
{
    $stored = lc_option('lc_data', []);
    if (!is_array($stored)) {
        $stored = [];
    }
    $stored['settings'] = lc_settings_from(is_array($stored['settings'] ?? null) ? $stored['settings'] : []);
    $stored['checks'] = is_array($stored['checks'] ?? null) ? $stored['checks'] : [];
    $stored['hosts'] = is_array($stored['hosts'] ?? null) ? $stored['hosts'] : [];
    $stored['cron_attempts'] = is_array($stored['cron_attempts'] ?? null) ? $stored['cron_attempts'] : [];

    return $stored;
}

/**
 * @param array<string, mixed> $data
 */
function lc_save(array $data): void
{
    lc_set_option('lc_data', $data);
}

/**
 * @param array<string, mixed> $settings
 * @return array<string, mixed>
 */
function lc_settings_from(array $settings): array
{
    $interval = (int) ($settings['interval'] ?? 604800);
    $batch = (int) ($settings['batch'] ?? 20);
    $unknown = (string) ($settings['unknown'] ?? 'default');

    return [
        'interval' => max(3600, min($interval, 86400 * 90)),
        'batch' => max(1, min($batch, 100)),
        'budget' => max(2, min((int) ($settings['budget'] ?? 8), 20)),
        'timeout' => max(2, min((int) ($settings['timeout'] ?? 8), 20)),
        'host_gap' => max(0, min((int) ($settings['host_gap'] ?? 1), 30)),
        'max_redirects' => max(0, min((int) ($settings['max_redirects'] ?? 5), 10)),
        'fail_threshold' => max(1, min((int) ($settings['fail_threshold'] ?? 2), 5)),
        'visitor_broken' => (bool) ($settings['visitor_broken'] ?? false),
        'unknown' => in_array($unknown, ['default', 'page', 'front'], true) ? $unknown : 'default',
        'wayback' => array_key_exists('wayback', $settings) ? (bool) $settings['wayback'] : true,
        'email' => lc_clean((string) ($settings['email'] ?? ''), 200),
        'webhook' => lc_clean((string) ($settings['webhook'] ?? ''), 500),
        'repeat_notifications' => (bool) ($settings['repeat_notifications'] ?? false),
        'cursor' => max(0, (int) ($settings['cursor'] ?? 0)),
        'last_full' => (int) ($settings['last_full'] ?? 0),
        'token_hash' => (string) ($settings['token_hash'] ?? ''),
        'token_set' => ($settings['token_hash'] ?? '') !== '',
    ];
}

/**
 * @return array<string, mixed>
 */
function lc_settings(): array
{
    return lc_data()['settings'];
}

/**
 * @param array<string, mixed> $patch
 * @return array{ok: bool, error: string}
 */
function lc_save_settings(array $patch): array
{
    $data = lc_data();
    $next = $data['settings'];
    foreach (['interval', 'batch', 'budget', 'timeout', 'host_gap', 'max_redirects', 'fail_threshold', 'visitor_broken', 'unknown', 'wayback', 'email', 'webhook', 'repeat_notifications'] as $key) {
        if (array_key_exists($key, $patch)) {
            $next[$key] = $patch[$key];
        }
    }
    if (($patch['email'] ?? '') !== '' && !filter_var((string) $patch['email'], FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'The notification address is not a valid email.'];
    }
    if (($patch['webhook'] ?? '') !== '' && !lc_public_https((string) $patch['webhook'])) {
        return ['ok' => false, 'error' => 'The webhook must be an https URL on a public host.'];
    }
    $data['settings'] = lc_settings_from($next);
    $data['settings']['token_hash'] = (string) ($next['token_hash'] ?? '');
    $data['settings']['cursor'] = (int) ($next['cursor'] ?? 0);
    $data['settings']['last_full'] = (int) ($next['last_full'] ?? 0);
    lc_save($data);

    return ['ok' => true, 'error' => ''];
}

function lc_public_https(string $url): bool
{
    $parts = parse_url($url);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !isset($parts['host'])) {
        return false;
    }
    $host = strtolower((string) $parts['host']);

    return $host !== 'localhost' && !lc_ip_blocked($host);
}

function lc_set_token(string $token): void
{
    $data = lc_data();
    $data['settings']['token_hash'] = $token === '' ? '' : password_hash($token, PASSWORD_DEFAULT);
    lc_save($data);
}

function lc_token_ok(string $given): bool
{
    if ($given === '') {
        return false;
    }
    $secrets = [];
    if (defined('YOURLS_LINK_CHECK_TOKEN') && is_string(YOURLS_LINK_CHECK_TOKEN)) {
        $secrets[] = YOURLS_LINK_CHECK_TOKEN;
    }
    $env = getenv('YOURLS_LINK_CHECK_TOKEN');
    if (is_string($env)) {
        $secrets[] = $env;
    }
    foreach ($secrets as $secret) {
        if ($secret !== '' && hash_equals($secret, $given)) {
            return true;
        }
    }
    $hash = (string) (lc_data()['settings']['token_hash'] ?? '');

    return $hash !== '' && password_verify($given, $hash);
}

function lc_clean(string $value, int $limit): string
{
    $value = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $value) ?? '');

    return strlen($value) > $limit ? substr($value, 0, $limit) : $value;
}

function lc_now(): int
{
    return isset($GLOBALS['lc_now']) && is_int($GLOBALS['lc_now']) ? $GLOBALS['lc_now'] : time();
}

/**
 * @return array<string, mixed>
 */
function lc_blank_check(): array
{
    return [
        'status' => 'unchecked',
        'code' => 0,
        'final_url' => '',
        'last_checked' => 0,
        'first_failed' => 0,
        'consecutive' => 0,
        'permanent' => false,
        'ignored' => false,
        'notified_status' => '',
        'pending_notice' => false,
        'archive_url' => '',
        'error' => '',
    ];
}

/**
 * @return array<string, mixed>
 */
function lc_check_row(string $keyword): array
{
    $data = lc_data();
    $row = is_array($data['checks'][$keyword] ?? null) ? $data['checks'][$keyword] : [];

    return array_merge(lc_blank_check(), $row);
}

/**
 * @param array<string, mixed> $row
 */
function lc_save_check(string $keyword, array $row): void
{
    $data = lc_data();
    $data['checks'][$keyword] = array_merge(lc_blank_check(), $row);
    lc_save($data);
}

/**
 * @return list<array{keyword: string, url: string, title: string, clicks: int}>
 */
function lc_all_links(): array
{
    if (isset($GLOBALS['lc_links']) && is_array($GLOBALS['lc_links'])) {
        $rows = [];
        foreach ($GLOBALS['lc_links'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = [
                'keyword' => (string) ($row['keyword'] ?? ''),
                'url' => (string) ($row['url'] ?? ''),
                'title' => (string) ($row['title'] ?? ''),
                'clicks' => (int) ($row['clicks'] ?? 0),
            ];
        }
        usort($rows, static fn (array $a, array $b): int => strcmp($a['keyword'], $b['keyword']));

        return $rows;
    }
    if (!function_exists('yourls_get_db') || !defined('YOURLS_DB_TABLE_URL')) {
        return [];
    }
    $table = str_replace('`', '', (string) YOURLS_DB_TABLE_URL);
    $fetched = yourls_get_db()->fetchObjects('SELECT keyword, url, title, clicks FROM `' . $table . '` ORDER BY keyword ASC');
    $rows = [];
    foreach ($fetched ?: [] as $row) {
        $rows[] = [
            'keyword' => (string) ($row->keyword ?? ''),
            'url' => (string) ($row->url ?? ''),
            'title' => (string) ($row->title ?? ''),
            'clicks' => (int) ($row->clicks ?? 0),
        ];
    }

    return $rows;
}

function lc_host_ready(string $host): bool
{
    $gap = (int) lc_settings()['host_gap'];
    if ($gap === 0) {
        return true;
    }
    $last = (int) (lc_data()['hosts'][$host] ?? 0);

    return lc_now() - $last >= $gap;
}

function lc_cron_allowed(): bool
{
    $data = lc_data();
    $key = hash('sha256', lc_clean((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 80));
    $row = is_array($data['cron_attempts'][$key] ?? null) ? $data['cron_attempts'][$key] : ['count' => 0, 'start' => lc_now()];
    if (lc_now() - (int) ($row['start'] ?? 0) > 600) {
        return true;
    }

    return (int) ($row['count'] ?? 0) < 8;
}

function lc_cron_fail(): void
{
    $data = lc_data();
    if (!isset($data['cron_attempts']) || !is_array($data['cron_attempts'])) {
        $data['cron_attempts'] = [];
    }
    $key = hash('sha256', lc_clean((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 80));
    $row = is_array($data['cron_attempts'][$key] ?? null) ? $data['cron_attempts'][$key] : ['count' => 0, 'start' => lc_now()];
    if (lc_now() - (int) ($row['start'] ?? 0) > 600) {
        $row = ['count' => 0, 'start' => lc_now()];
    }
    $row['count'] = (int) $row['count'] + 1;
    $data['cron_attempts'][$key] = $row;
    lc_save($data);
}

function lc_host_mark(string $host): void
{
    $data = lc_data();
    $data['hosts'][$host] = lc_now();
    lc_save($data);
}
