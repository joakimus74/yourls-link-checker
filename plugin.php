<?php
/*
Plugin Name: Link check
Plugin URI: https://yourls.org/
Description: Check short-link targets in batches, with a public page for broken and unknown links.
Version: 1.0.0
Author: YOURLS AI Connector contributors
Author URI: https://yourls.org/
License: MIT
*/

if (!defined('YOURLS_ABSPATH')) {
    http_response_code(403);
    exit;
}

define('LC_VERSION', '1.0.0');

require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/guard.php';
require_once __DIR__ . '/includes/check.php';
require_once __DIR__ . '/includes/pages.php';
require_once __DIR__ . '/includes/hooks.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/admin.php';

foreach ([
    'run-link-check' => 'lc_api_run',
    'list-link-checks' => 'lc_api_list',
    'get-link-status' => 'lc_api_get',
    'ignore-link-check' => 'lc_api_ignore',
    'update-link-target' => 'lc_api_update',
    'accept-link-redirect' => 'lc_api_accept',
] as $lcAction => $lcCallback) {
    yourls_add_filter('api_action_' . $lcAction, $lcCallback);
}

yourls_add_filter('ai_connector_actions', 'lc_filter_actions');
yourls_add_filter('table_add_row_cell_array', 'lc_filter_cells', 10, 2);
yourls_add_filter('table_head_cells', 'lc_filter_head');
yourls_add_action('plugins_loaded', 'lc_dispatch');
yourls_add_action('plugins_loaded', 'lc_register_admin_page');
yourls_add_action('html_head', 'lc_on_admin_head');
yourls_add_action('pre_redirect', 'lc_on_pre_redirect', 5, 2);
yourls_add_action('redirect_keyword_not_found', 'lc_on_unknown');
