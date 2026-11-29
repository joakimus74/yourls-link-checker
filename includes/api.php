<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('LC_TESTING')) {
    http_response_code(403);
    exit;
}

function lc_api_run($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (lc_api_user() === null) {
        return lc_error(403, 'Sign in before checking links.');
    }
    $keyword = lc_request_text('keyword', 200);
    if ($keyword !== '') {
        $link = lc_find_link($keyword);
        if ($link === null) {
            return lc_error(404, 'That short link was not found.');
        }
        $result = lc_check_url($link['url']);
        $applied = lc_apply_result($keyword, $result);

        return lc_ok('Link checked.', ['keyword' => $keyword, 'status' => $applied['status'], 'code' => $result['code'], 'final_url' => $result['final_url']]);
    }
    $batch = lc_run_batch();

    return lc_ok('A batch was checked.', $batch);
}

function lc_api_list($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (lc_api_user() === null) {
        return lc_error(403, 'Sign in before reading link checks.');
    }
    $filter = lc_request_text('status', 40);
    if ($filter === '') {
        $filter = 'all';
    }
    $rows = lc_sort_rows(lc_admin_rows(lc_all_links(), $filter), 'keyword', 'asc');
    $public = [];
    foreach ($rows as $row) {
        $public[] = lc_public_row($row);
    }

    return lc_ok('Link checks.', ['links' => $public]);
}

function lc_api_get($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (lc_api_user() === null) {
        return lc_error(403, 'Sign in before reading link checks.');
    }
    $keyword = lc_request_text('keyword', 200);
    $link = lc_find_link($keyword);
    if ($link === null) {
        return lc_error(404, 'That short link was not found.');
    }

    return lc_ok('Link status.', lc_public_row(array_merge($link, lc_check_row($keyword))));
}

function lc_api_ignore($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (lc_api_user() === null) {
        return lc_error(403, 'Sign in before changing link checks.');
    }
    $keyword = lc_request_text('keyword', 200);
    $ignore = lc_request_text('ignored', 1) !== '0';
    if (!lc_set_ignored($keyword, $ignore)) {
        return lc_error(404, 'That short link was not found.');
    }

    return lc_ok($ignore ? 'Link ignored.' : 'Link is checked again.', ['keyword' => $keyword, 'ignored' => $ignore]);
}

function lc_api_update($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (lc_api_user() === null) {
        return lc_error(403, 'Sign in before changing a link.');
    }
    $result = lc_update_target(lc_request_text('keyword', 200), lc_request_text('url', 2000));
    if (!$result['ok']) {
        return lc_error(400, $result['error']);
    }

    return lc_ok('Target updated.', ['keyword' => lc_request_text('keyword', 200)]);
}

function lc_api_accept($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (lc_api_user() === null) {
        return lc_error(403, 'Sign in before changing a link.');
    }
    $result = lc_accept_redirect(lc_request_text('keyword', 200));
    if (!$result['ok']) {
        return lc_error(400, $result['error']);
    }

    return lc_ok('The permanent redirect is now the target.', ['keyword' => lc_request_text('keyword', 200)]);
}

/**
 * @param array<string, mixed> $actions
 * @return array<string, mixed>
 */
function lc_filter_actions($actions)
{
    if (!is_array($actions)) {
        $actions = [];
    }
    $catalog = [
        'run-link-check' => ['Run link check', 'Check one short link, or a batch of links. Does not delete anything.', true, false, false],
        'list-link-checks' => ['List link checks', 'List checked links. Filter with status: broken, redirected, unverified, or another stored status. Read-only.', false, false, true],
        'get-link-status' => ['Get link status', 'Read the stored check for one short link. Read-only.', false, false, true],
        'ignore-link-check' => ['Ignore link check', 'Ignore a short link, or check it again when ignored is 0.', true, false, true],
        'update-link-target' => ['Update link target', 'Replace the target URL of a short link. Needs approval.', true, true, false],
        'accept-link-redirect' => ['Accept permanent redirect', 'Replace the target with the stored permanent final URL. Needs approval.', true, true, false],
    ];
    foreach ($catalog as $name => [$title, $description, $mutating, $destructive, $idempotent]) {
        $actions[$name] = [
            'title' => $title,
            'description' => $description,
            'mutating' => $mutating,
            'destructive' => $destructive,
            'idempotent' => $idempotent,
            'confirmation' => false,
            'source' => 'link-checker',
            'params' => [],
        ];
    }

    return $actions;
}

/**
 * @return array{keyword: string, url: string, title: string, clicks: int}|null
 */
function lc_find_link(string $keyword): ?array
{
    foreach (lc_all_links() as $link) {
        if ($link['keyword'] === $keyword) {
            return $link;
        }
    }

    return null;
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function lc_public_row(array $row): array
{
    return [
        'keyword' => (string) ($row['keyword'] ?? ''),
        'title' => (string) ($row['title'] ?? ''),
        'url' => (string) ($row['url'] ?? ''),
        'status' => (string) ($row['status'] ?? 'unchecked'),
        'code' => (int) ($row['code'] ?? 0),
        'final_url' => (string) ($row['final_url'] ?? ''),
        'clicks' => (int) ($row['clicks'] ?? 0),
        'last_checked' => (int) ($row['last_checked'] ?? 0),
        'first_failed' => (int) ($row['first_failed'] ?? 0),
        'consecutive' => (int) ($row['consecutive'] ?? 0),
        'permanent' => (bool) ($row['permanent'] ?? false),
        'ignored' => (bool) ($row['ignored'] ?? false),
    ];
}

function lc_api_user(): ?string
{
    if (defined('YOURLS_USER') && is_string(YOURLS_USER) && YOURLS_USER !== '') {
        return YOURLS_USER;
    }

    return null;
}

function lc_request_text(string $key, int $limit): string
{
    $value = $_REQUEST[$key] ?? '';

    return is_string($value) ? lc_clean($value, $limit) : '';
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function lc_ok(string $message, array $extra): array
{
    return array_merge(['statusCode' => 200, 'message' => 'success', 'simple' => $message], $extra);
}

/**
 * @return array<string, mixed>
 */
function lc_error(int $code, string $message): array
{
    return ['statusCode' => $code, 'errorCode' => (string) $code, 'message' => $message, 'simple' => $message];
}
