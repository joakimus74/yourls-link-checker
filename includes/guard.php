<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('LC_TESTING')) {
    http_response_code(403);
    exit;
}

function lc_ip_blocked(string $ip): bool
{
    $ip = strtolower(trim($ip));
    if (str_starts_with($ip, '::ffff:')) {
        $ip = substr($ip, 7);
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $long = ip2long($ip);
        if ($long === false) {
            return true;
        }
        foreach ([
            ['0.0.0.0', '0.255.255.255'],
            ['10.0.0.0', '10.255.255.255'],
            ['100.64.0.0', '100.127.255.255'],
            ['127.0.0.0', '127.255.255.255'],
            ['169.254.0.0', '169.254.255.255'],
            ['172.16.0.0', '172.31.255.255'],
            ['192.168.0.0', '192.168.255.255'],
        ] as [$start, $end]) {
            $from = ip2long($start);
            $to = ip2long($end);
            if ($from !== false && $to !== false && $long >= $from && $long <= $to) {
                return true;
            }
        }

        return false;
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return false;
    }
    if ($ip === '::1' || $ip === '::') {
        return true;
    }
    $head = substr($ip, 0, 4);
    if (str_starts_with($ip, 'fe80:') || str_starts_with($ip, 'fc') || str_starts_with($ip, 'fd')) {
        return true;
    }

    return $head === '::ff';
}

/**
 * @return list<string>
 */
function lc_resolve_host(string $host): array
{
    if (isset($GLOBALS['lc_resolve']) && is_callable($GLOBALS['lc_resolve'])) {
        $ips = ($GLOBALS['lc_resolve'])($host);

        return is_array($ips) ? array_values(array_filter($ips, 'is_string')) : [];
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return [$host];
    }
    $ips = @gethostbynamel($host);

    return is_array($ips) ? $ips : [];
}

/**
 * @return array{ok: bool, error: string, ips: list<string>}
 */
function lc_guard_url(string $url, bool $allowLoopback = false): array
{
    $parts = parse_url($url);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
        return ['ok' => false, 'error' => 'The address is not a usable URL.', 'ips' => []];
    }
    $scheme = strtolower((string) $parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return ['ok' => false, 'error' => 'Only http and https addresses can be checked.', 'ips' => []];
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        return ['ok' => false, 'error' => 'Addresses with a username or password are refused.', 'ips' => []];
    }
    $host = strtolower((string) $parts['host']);
    if ($host === 'localhost' || $host === 'metadata.google.internal') {
        return ['ok' => false, 'error' => 'That host is not a public address.', 'ips' => []];
    }
    $ips = lc_resolve_host($host);
    if ($ips === []) {
        return ['ok' => false, 'error' => 'dns', 'ips' => []];
    }
    foreach ($ips as $ip) {
        if (lc_ip_blocked($ip) && !($allowLoopback && lc_is_loopback($ip))) {
            return ['ok' => false, 'error' => 'That address resolves to a private network.', 'ips' => $ips];
        }
    }

    return ['ok' => true, 'error' => '', 'ips' => $ips];
}

function lc_is_loopback(string $ip): bool
{
    if ($ip === '::1') {
        return true;
    }
    $long = ip2long($ip);

    return $long !== false && $long >= ip2long('127.0.0.0') && $long <= ip2long('127.255.255.255');
}

function lc_user_agent(): string
{
    return 'YOURLS-LinkChecker/1.0 (+https://yourls.org/; link status check; not a browser)';
}

/**
 * @param array{code?: int, error?: string, redirected?: bool, permanent?: bool} $result
 */
function lc_classify(array $result): string
{
    $error = (string) ($result['error'] ?? '');
    if ($error === 'timeout') {
        return 'timeout';
    }
    if ($error === 'dns') {
        return 'dns';
    }
    if ($error === 'tls') {
        return 'tls';
    }
    if ($error === 'refused') {
        return 'refused';
    }
    $code = (int) ($result['code'] ?? 0);
    if (in_array($code, [401, 403, 429], true)) {
        return 'unverified';
    }
    if ($code >= 500 && $code <= 599) {
        return 'server';
    }
    if ($code >= 400 && $code <= 499) {
        return 'broken';
    }
    if ($code >= 200 && $code <= 399 && !empty($result['redirected'])) {
        return 'redirected';
    }
    if ($code >= 200 && $code <= 299) {
        return 'ok';
    }

    return 'server';
}

function lc_is_failing(string $status): bool
{
    return in_array($status, ['broken', 'server', 'timeout', 'dns', 'tls'], true);
}
