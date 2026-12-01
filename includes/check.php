<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('LC_TESTING')) {
    http_response_code(403);
    exit;
}

/**
 * @return array{class: string, code: int, final_url: string, permanent: bool, error: string}
 */
function lc_check_url(string $url, bool $allowLoopback = false): array
{
    $empty = ['class' => 'refused', 'code' => 0, 'final_url' => $url, 'permanent' => false, 'error' => 'refused'];
    $current = $url;
    $permanent = false;
    $redirected = false;
    $settings = lc_settings();
    for ($hop = 0; $hop <= (int) $settings['max_redirects']; $hop++) {
        $guard = lc_guard_url($current, $allowLoopback);
        if (!$guard['ok']) {
            $class = $guard['error'] === 'dns' ? 'dns' : 'refused';

            return ['class' => $class, 'code' => 0, 'final_url' => $current, 'permanent' => false, 'error' => $class === 'dns' ? 'dns' : 'refused'];
        }
        $host = strtolower((string) parse_url($current, PHP_URL_HOST));
        // The gap is between links. Redirect hops of this same check must not wait or the next cron repeats this link forever.
        if ($hop === 0 && !lc_host_ready($host)) {
            return ['class' => 'retry', 'code' => 0, 'final_url' => $current, 'permanent' => $permanent, 'error' => 'rate'];
        }
        $response = lc_request('HEAD', $current, $guard['ips'][0] ?? '', $allowLoopback);
        if (lc_head_rejected($response)) {
            $response = lc_request('GET', $current, $guard['ips'][0] ?? '', $allowLoopback);
        }
        lc_host_mark($host);
        if (($response['error'] ?? '') !== '') {
            $class = lc_classify(['error' => (string) $response['error']]);

            return ['class' => $class, 'code' => 0, 'final_url' => $current, 'permanent' => false, 'error' => $class];
        }
        $code = (int) ($response['code'] ?? 0);
        $location = (string) ($response['location'] ?? '');
        if ($code >= 300 && $code <= 399 && $location !== '' && $hop < (int) $settings['max_redirects']) {
            $redirected = true;
            if (in_array($code, [301, 308], true)) {
                $permanent = true;
            }
            $current = lc_resolve_redirect($current, $location);
            continue;
        }
        $class = lc_classify(['code' => $code, 'redirected' => $redirected && lc_urls_differ($url, $current), 'error' => '']);

        return ['class' => $class, 'code' => $code, 'final_url' => $current, 'permanent' => $permanent && lc_urls_differ($url, $current), 'error' => ''];
    }

    return $empty;
}

/**
 * @param array{code?: int, error?: string} $response
 */
function lc_head_rejected(array $response): bool
{
    if (($response['error'] ?? '') !== '') {
        return false;
    }
    $code = (int) ($response['code'] ?? 0);

    return in_array($code, [400, 403, 405, 501], true) || $code === 0;
}

function lc_urls_differ(string $start, string $final): bool
{
    return rtrim($start, '/') !== rtrim($final, '/');
}

function lc_resolve_redirect(string $base, string $location): string
{
    if (preg_match('#^https?://#i', $location)) {
        return $location;
    }
    $parts = parse_url($base);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
        return $location;
    }
    $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (str_starts_with($location, '/')) {
        return $origin . $location;
    }
    $path = (string) ($parts['path'] ?? '/');
    $dir = rtrim(str_replace('\\', '/', dirname($path)), '/');

    return $origin . $dir . '/' . $location;
}

/**
 * @return array{code: int, location: string, error: string}
 */
function lc_request(string $method, string $url, string $pinnedIp, bool $allowLoopback = false): array
{
    if (isset($GLOBALS['lc_http']) && is_callable($GLOBALS['lc_http'])) {
        $result = ($GLOBALS['lc_http'])($method, $url);
        if (!is_array($result)) {
            return ['code' => 0, 'location' => '', 'error' => 'server'];
        }

        return [
            'code' => (int) ($result['code'] ?? 0),
            'location' => (string) ($result['location'] ?? ''),
            'error' => (string) ($result['error'] ?? ''),
        ];
    }
    $guard = lc_guard_url($url, $allowLoopback);
    if (!$guard['ok']) {
        return ['code' => 0, 'location' => '', 'error' => $guard['error'] === 'dns' ? 'dns' : 'refused'];
    }
    $ip = $pinnedIp !== '' ? $pinnedIp : ($guard['ips'][0] ?? '');
    if (function_exists('curl_init')) {
        return lc_request_curl($method, $url, $ip);
    }

    return lc_request_stream($method, $url);
}

/**
 * @return array{code: int, location: string, error: string}
 */
function lc_request_curl(string $method, string $url, string $ip): array
{
    $parts = parse_url($url);
    $host = is_array($parts) ? (string) ($parts['host'] ?? '') : '';
    $port = is_array($parts) && isset($parts['port']) ? (int) $parts['port'] : ((($parts['scheme'] ?? '') === 'https') ? 443 : 80);
    $ch = curl_init($url);
    if ($ch === false) {
        return ['code' => 0, 'location' => '', 'error' => 'server'];
    }
    $timeout = (int) lc_settings()['timeout'];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_NOBODY => $method === 'HEAD',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
        CURLOPT_USERAGENT => lc_user_agent(),
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    ]);
    if ($ip !== '' && $host !== '') {
        curl_setopt($ch, CURLOPT_RESOLVE, [$host . ':' . $port . ':' . $ip]);
    }
    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($errno !== 0) {
        return ['code' => 0, 'location' => '', 'error' => lc_curl_error($errno)];
    }
    $location = '';
    if (is_string($raw) && preg_match('/^Location:\s*(\S+)/mi', $raw, $match)) {
        $location = trim($match[1]);
    }

    return ['code' => $code, 'location' => $location, 'error' => ''];
}

function lc_curl_error(int $errno): string
{
    if (in_array($errno, [6], true)) {
        return 'dns';
    }
    if (in_array($errno, [28], true)) {
        return 'timeout';
    }
    if (in_array($errno, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83], true)) {
        return 'tls';
    }

    return 'server';
}

/**
 * @return array{code: int, location: string, error: string}
 */
function lc_request_stream(string $method, string $url): array
{
    $timeout = (int) lc_settings()['timeout'];
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'timeout' => $timeout,
            'follow_location' => 0,
            'ignore_errors' => true,
            'header' => "User-Agent: " . lc_user_agent() . "\r\nAccept: */*\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $started = microtime(true);
    $body = @file_get_contents($url, false, $context);
    $elapsed = microtime(true) - $started;
    if (!isset($http_response_header) || !is_array($http_response_header)) {
        $last = error_get_last();
        $message = is_array($last) ? strtolower((string) ($last['message'] ?? '')) : '';
        if (str_contains($message, 'timed out') || str_contains($message, 'timeout') || $elapsed >= max(1, $timeout) - 0.25) {
            return ['code' => 0, 'location' => '', 'error' => 'timeout'];
        }
        if (str_contains($message, 'getaddrinfo') || str_contains($message, 'php_network_getaddresses') || str_contains($message, 'name or service')) {
            return ['code' => 0, 'location' => '', 'error' => 'dns'];
        }
        if (str_contains($message, 'ssl') || str_contains($message, 'certificate')) {
            return ['code' => 0, 'location' => '', 'error' => 'tls'];
        }

        return ['code' => 0, 'location' => '', 'error' => 'server'];
    }
    $code = 0;
    $statusLine = (string) ($http_response_header[0] ?? '');
    if (preg_match('/\s(\d{3})\b/', $statusLine, $match)) {
        $code = (int) $match[1];
    }
    if ($code === 0) {
        $last = error_get_last();
        $message = is_array($last) ? strtolower((string) ($last['message'] ?? '')) : '';
        if (str_contains($message, 'timed out') || str_contains($message, 'timeout') || $elapsed >= max(1, $timeout) - 0.25) {
            return ['code' => 0, 'location' => '', 'error' => 'timeout'];
        }
        if (str_contains($message, 'getaddrinfo') || str_contains($message, 'name or service')) {
            return ['code' => 0, 'location' => '', 'error' => 'dns'];
        }
        if (str_contains($message, 'ssl') || str_contains($message, 'certificate')) {
            return ['code' => 0, 'location' => '', 'error' => 'tls'];
        }

        return ['code' => 0, 'location' => '', 'error' => 'server'];
    }
    $location = '';
    foreach ($http_response_header as $header) {
        if (preg_match('/^Location:\s*(\S+)/i', $header, $match)) {
            $location = trim($match[1]);
        }
    }
    unset($body);

    return ['code' => $code, 'location' => $location, 'error' => ''];
}

/**
 * @param array{class: string, code: int, final_url: string, permanent: bool, error: string} $result
 * @return array{status: string, notify: bool}
 */
function lc_apply_result(string $keyword, array $result): array
{
    $row = lc_check_row($keyword);
    if (!empty($row['ignored'])) {
        return ['status' => 'ignored', 'notify' => false];
    }
    $previous = (string) $row['status'];
    $class = $result['class'];
    $now = lc_now();
    $row['code'] = $result['code'];
    $row['final_url'] = $result['final_url'];
    $row['last_checked'] = $now;
    $row['permanent'] = $result['permanent'];
    $row['error'] = $result['error'];
    if ($class === 'retry') {
        lc_save_check($keyword, $row);

        return ['status' => $previous, 'notify' => false];
    }
    if (in_array($class, ['ok', 'redirected'], true)) {
        $row['status'] = $class;
        $row['consecutive'] = 0;
        $row['first_failed'] = 0;
    } elseif (in_array($class, ['unverified', 'refused'], true)) {
        $row['status'] = $class;
    } else {
        $row['consecutive'] = (int) $row['consecutive'] + 1;
        if ((int) $row['first_failed'] === 0) {
            $row['first_failed'] = $now;
        }
        $threshold = (int) lc_settings()['fail_threshold'];
        $row['status'] = $row['consecutive'] >= $threshold ? $class : 'retry';
    }
    $notify = false;
    if (lc_is_failing((string) $row['status']) && ($previous !== $row['status'] || lc_settings()['repeat_notifications'])) {
        if (lc_settings()['repeat_notifications'] || (string) $row['notified_status'] !== (string) $row['status']) {
            $row['pending_notice'] = true;
            $notify = true;
        }
    }
    if (!lc_is_failing((string) $row['status'])) {
        $row['pending_notice'] = false;
    }
    lc_save_check($keyword, $row);

    return ['status' => (string) $row['status'], 'notify' => $notify];
}

/**
 * @return array{checked: int, done: bool, remaining: int}
 */
function lc_run_batch(): array
{
    $settings = lc_settings();
    $links = lc_all_links();
    $total = count($links);
    $cursor = min((int) $settings['cursor'], $total);
    $start = microtime(true);
    $checked = 0;
    $index = $cursor;
    while ($index < $total && $checked < (int) $settings['batch']) {
        if (microtime(true) - $start > (int) $settings['budget']) {
            break;
        }
        $link = $links[$index];
        $row = lc_check_row($link['keyword']);
        if (!empty($row['ignored'])) {
            $index++;
            continue;
        }
        $host = strtolower((string) parse_url($link['url'], PHP_URL_HOST));
        if ($host !== '' && !lc_host_ready($host) && !lc_wait_for_host($host, $start + (int) $settings['budget'])) {
            $index++;
            continue;
        }
        $result = lc_check_url($link['url']);
        if ($result['class'] === 'retry' && $result['error'] === 'rate') {
            $index++;
            continue;
        }
        $applied = lc_apply_result($link['keyword'], $result);
        if ($applied['status'] === 'broken' && lc_settings()['wayback']) {
            lc_remember_archive($link['keyword'], $link['url']);
        }
        $checked++;
        $index++;
    }
    $data = lc_data();
    $done = $index >= $total;
    $data['settings']['cursor'] = $done ? 0 : $index;
    if ($done) {
        $data['settings']['last_full'] = lc_now();
        lc_save($data);
        lc_send_summary();
    } else {
        lc_save($data);
    }

    return ['checked' => $checked, 'done' => $done, 'remaining' => max(0, $total - $index)];
}

function lc_wait_for_host(string $host, float $deadline): bool
{
    if ($host === '' || lc_host_ready($host)) {
        return true;
    }
    $gap = (int) lc_settings()['host_gap'];
    $last = (int) (lc_data()['hosts'][$host] ?? 0);
    $wait = ($last + $gap) - lc_now();
    if ($wait <= 0) {
        return true;
    }
    if ($wait > $gap) {
        $wait = $gap;
    }
    if (microtime(true) + $wait > $deadline) {
        return false;
    }
    usleep((int) ($wait * 1000000));
    if (isset($GLOBALS['lc_now']) && is_int($GLOBALS['lc_now'])) {
        $GLOBALS['lc_now'] += $wait;
    }

    return lc_host_ready($host);
}

function lc_run_is_due(): bool
{
    $settings = lc_settings();

    return lc_now() - (int) $settings['last_full'] >= (int) $settings['interval'];
}

function lc_maybe_pseudo_cron(): void
{
    $settings = lc_settings();
    if ((int) $settings['cursor'] > 0 || lc_run_is_due()) {
        lc_run_batch();
    }
}

function lc_remember_archive(string $keyword, string $url): void
{
    if (isset($GLOBALS['lc_archive']) && is_string($GLOBALS['lc_archive']) && $GLOBALS['lc_archive'] !== '') {
        $row = lc_check_row($keyword);
        $row['archive_url'] = $GLOBALS['lc_archive'];
        lc_save_check($keyword, $row);

        return;
    }
    if (isset($GLOBALS['lc_http'])) {
        return;
    }
    $lookup = 'https://archive.org/wayback/available?url=' . rawurlencode($url);
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 6,
            'header' => 'User-Agent: ' . lc_user_agent() . "\r\n",
            'ignore_errors' => true,
        ],
    ]);
    $raw = @file_get_contents($lookup, false, $context);
    $parsed = is_string($raw) ? json_decode($raw, true) : null;
    $snap = is_array($parsed) ? ($parsed['archived_snapshots']['closest'] ?? null) : null;
    if (!is_array($snap) || empty($snap['available']) || !is_string($snap['url'] ?? null)) {
        return;
    }
    if (!str_starts_with($snap['url'], 'https://web.archive.org/')) {
        return;
    }
    $row = lc_check_row($keyword);
    $row['archive_url'] = $snap['url'];
    lc_save_check($keyword, $row);
}

/**
 * @return list<array<string, mixed>>
 */
function lc_pending_notices(): array
{
    $rows = [];
    foreach (lc_all_links() as $link) {
        $check = lc_check_row($link['keyword']);
        if (empty($check['pending_notice'])) {
            continue;
        }
        $rows[] = array_merge($link, $check);
    }

    return $rows;
}

function lc_send_summary(): void
{
    $rows = lc_pending_notices();
    if ($rows === []) {
        return;
    }
    $lines = ["Links that newly need attention:", ''];
    foreach ($rows as $row) {
        $lines[] = $row['keyword'] . ' ' . $row['status'] . ' ' . $row['url'];
    }
    $body = implode("\n", $lines);
    $settings = lc_settings();
    if ($settings['email'] !== '') {
        lc_send_mail((string) $settings['email'], 'YOURLS link check', $body);
    }
    if ($settings['webhook'] !== '') {
        lc_post_json((string) $settings['webhook'], json_encode(['event' => 'link-check', 'links' => $rows], JSON_UNESCAPED_SLASHES) ?: '{}');
    }
    foreach ($rows as $row) {
        $check = lc_check_row($row['keyword']);
        $check['pending_notice'] = false;
        $check['notified_status'] = (string) $check['status'];
        lc_save_check($row['keyword'], $check);
    }
}

function lc_post_json(string $url, string $body): void
{
    if (isset($GLOBALS['lc_webhook']) && is_array($GLOBALS['lc_webhook'])) {
        $GLOBALS['lc_webhook'][] = ['url' => $url, 'body' => $body];

        return;
    }
    $guard = lc_guard_url($url);
    if (!$guard['ok']) {
        return;
    }
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'timeout' => 8,
            'header' => "Content-Type: application/json\r\nUser-Agent: " . lc_user_agent() . "\r\n",
            'content' => $body,
            'ignore_errors' => true,
        ],
    ]);
    @file_get_contents($url, false, $context);
}

function lc_send_mail(string $to, string $subject, string $body): bool
{
    if (isset($GLOBALS['lc_mail']) && is_array($GLOBALS['lc_mail'])) {
        $GLOBALS['lc_mail'][] = ['to' => $to, 'subject' => $subject, 'body' => $body];

        return true;
    }
    if (!function_exists('mail')) {
        return false;
    }

    return @mail($to, $subject, $body, 'Content-Type: text/plain; charset=UTF-8');
}

/**
 * @return array{ok: bool, error: string}
 */
function lc_update_target(string $keyword, string $url): array
{
    $guard = lc_guard_url($url);
    if (!$guard['ok']) {
        return ['ok' => false, 'error' => $guard['error'] === 'dns' ? 'The new target could not be resolved.' : 'The new target is not a public http(s) address.'];
    }
    $found = false;
    foreach (lc_all_links() as $link) {
        if ($link['keyword'] === $keyword) {
            $found = true;
        }
    }
    if (!$found && !(isset($GLOBALS['lc_links']) && is_array($GLOBALS['lc_links']))) {
        return ['ok' => false, 'error' => 'That short link was not found.'];
    }
    if (isset($GLOBALS['lc_links']) && is_array($GLOBALS['lc_links'])) {
        foreach ($GLOBALS['lc_links'] as $index => $link) {
            if (is_array($link) && ($link['keyword'] ?? '') === $keyword) {
                $GLOBALS['lc_links'][$index]['url'] = $url;
                $found = true;
            }
        }
    }
    if (!$found) {
        return ['ok' => false, 'error' => 'That short link was not found.'];
    }
    if (function_exists('yourls_edit_link')) {
        yourls_edit_link($url, $keyword, $keyword);
    }
    $row = lc_check_row($keyword);
    $row['status'] = 'unchecked';
    $row['final_url'] = '';
    $row['consecutive'] = 0;
    $row['pending_notice'] = false;
    lc_save_check($keyword, $row);

    return ['ok' => true, 'error' => ''];
}

/**
 * @return array{ok: bool, error: string}
 */
function lc_accept_redirect(string $keyword): array
{
    $row = lc_check_row($keyword);
    if (($row['status'] ?? '') !== 'redirected' || empty($row['permanent']) || !is_string($row['final_url']) || $row['final_url'] === '') {
        return ['ok' => false, 'error' => 'There is no permanent redirect to accept.'];
    }

    return lc_update_target($keyword, (string) $row['final_url']);
}

function lc_set_ignored(string $keyword, bool $ignored): bool
{
    $found = false;
    foreach (lc_all_links() as $link) {
        if ($link['keyword'] === $keyword) {
            $found = true;
        }
    }
    if (!$found) {
        return false;
    }
    $row = lc_check_row($keyword);
    $row['ignored'] = $ignored;
    if ($ignored) {
        $row['status'] = 'ignored';
        $row['pending_notice'] = false;
    }
    lc_save_check($keyword, $row);

    return true;
}
