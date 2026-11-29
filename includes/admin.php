<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('LC_TESTING')) {
    http_response_code(403);
    exit;
}

function lc_register_admin_page(): void
{
    yourls_register_plugin_page('link-checker', 'Link check', 'lc_admin_page');
}

function lc_admin_page(): void
{
    $nonce = function_exists('yourls_create_nonce') ? yourls_create_nonce('link-checker') : '';
    if ((string) ($_GET['lc_export'] ?? '') === '1') {
        if (function_exists('yourls_verify_nonce')) {
            yourls_verify_nonce('link-checker', $_GET['nonce'] ?? false);
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="link-check.csv"');
        echo lc_csv(lc_admin_rows(lc_all_links(), 'all'));
        exit;
    }
    $errors = [];
    $newToken = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (function_exists('yourls_verify_nonce')) {
            yourls_verify_nonce('link-checker', $_POST['nonce'] ?? false);
        }
        $handled = lc_admin_handle($_POST);
        $errors = $handled['errors'];
        $newToken = $handled['token'];
    }
    $filter = (string) ($_GET['filter'] ?? 'all');
    $sort = (string) ($_GET['sort'] ?? 'keyword');
    $dir = (string) ($_GET['dir'] ?? 'asc');
    echo lc_render_admin([
        'lang' => lc_lang(),
        'action' => 'plugins.php?page=link-checker',
        'nonce' => $nonce,
        'settings' => lc_settings(),
        'rows' => lc_sort_rows(lc_admin_rows(lc_all_links(), $filter), $sort, $dir),
        'sort' => $sort,
        'dir' => $dir,
        'filter' => $filter,
        'errors' => $errors,
        'new_token' => $newToken,
    ]);
}

/**
 * @param array<string, mixed> $post
 * @return array{errors: list<array{message: string}>, token: string}
 */
function lc_admin_handle(array $post): array
{
    $form = (string) ($post['lc_form'] ?? '');
    if ($form === 'check') {
        $link = lc_find_link((string) ($post['keyword'] ?? ''));
        if ($link === null) {
            return ['errors' => [['message' => 'That short link was not found.']], 'token' => ''];
        }
        lc_apply_result($link['keyword'], lc_check_url($link['url']));

        return ['errors' => [], 'token' => ''];
    }
    if ($form === 'batch') {
        lc_run_batch();

        return ['errors' => [], 'token' => ''];
    }
    if ($form === 'ignore' || $form === 'unignore') {
        if (!lc_set_ignored((string) ($post['keyword'] ?? ''), $form === 'ignore')) {
            return ['errors' => [['message' => 'That short link was not found.']], 'token' => ''];
        }

        return ['errors' => [], 'token' => ''];
    }
    if ($form === 'update') {
        $result = lc_update_target((string) ($post['keyword'] ?? ''), (string) ($post['url'] ?? ''));

        return ['errors' => $result['ok'] ? [] : [['message' => $result['error']]], 'token' => ''];
    }
    if ($form === 'accept') {
        $result = lc_accept_redirect((string) ($post['keyword'] ?? ''));

        return ['errors' => $result['ok'] ? [] : [['message' => $result['error']]], 'token' => ''];
    }
    if ($form === 'settings') {
        $days = (int) ($post['interval'] ?? 7);
        $token = (string) ($post['token'] ?? '');
        $saved = lc_save_settings([
            'interval' => max(1, $days) * 86400,
            'batch' => (int) ($post['batch'] ?? 20),
            'email' => (string) ($post['email'] ?? ''),
            'webhook' => (string) ($post['webhook'] ?? ''),
            'repeat_notifications' => ($post['repeat'] ?? '') === '1',
            'visitor_broken' => ($post['visitor_broken'] ?? '') === '1',
            'wayback' => ($post['wayback'] ?? '') === '1',
            'unknown' => (string) ($post['unknown'] ?? 'default'),
        ]);
        if (!$saved['ok']) {
            return ['errors' => [['message' => $saved['error']]], 'token' => ''];
        }
        if ($token !== '') {
            lc_set_token($token);

            return ['errors' => [], 'token' => $token];
        }

        return ['errors' => [], 'token' => ''];
    }

    return ['errors' => [], 'token' => ''];
}
