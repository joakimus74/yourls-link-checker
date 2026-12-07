<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('LC_TESTING')) {
    http_response_code(403);
    exit;
}

function lc_lang(): string
{
    if (function_exists('fpt_request_lang')) {
        return fpt_request_lang();
    }
    $query = strtolower((string) ($_GET['lang'] ?? ''));
    if (in_array($query, ['sv', 'en'], true)) {
        return $query;
    }
    $header = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));

    return str_starts_with(trim($header), 'sv') ? 'sv' : 'en';
}

function lc_t(string $key, ?string $lang = null): string
{
    $lang ??= lc_lang();
    $strings = [
        'en' => [
            'title' => 'Link check',
            'intro' => 'Targets are checked in small batches. A link is marked broken only after repeated failures. A private address is refused.',
            'status' => 'Status',
            'keyword' => 'Keyword',
            'link_title' => 'Title',
            'target' => 'Target',
            'final' => 'Final URL',
            'clicks' => 'Clicks',
            'checked' => 'Last checked',
            'actions' => 'Actions',
            'filter' => 'Show',
            'all' => 'All',
            'check' => 'Check now',
            'check_all' => 'Check a batch',
            'ignore' => 'Ignore',
            'unignore' => 'Stop ignoring',
            'update' => 'Update target',
            'accept' => 'Use final URL',
            'export' => 'Download CSV',
            'save' => 'Save settings',
            'settings' => 'Settings',
            'interval' => 'Days between full checks',
            'batch' => 'Links per batch',
            'email' => 'Email for new failures',
            'webhook' => 'Webhook URL',
            'repeat' => 'Repeat the same failures every run',
            'visitor' => 'Show a page instead of redirecting a broken link',
            'unknown' => 'Unknown keywords',
            'unknown_default' => 'Leave the usual YOURLS behaviour',
            'unknown_page' => 'Show a page',
            'unknown_front' => 'Redirect to the front page',
            'wayback' => 'Look up an archive.org copy when a link is broken',
            'empty' => 'No links match this filter.',
            'broken_h' => 'This short link is not working',
            'broken_p' => 'The page it points to could not be opened. It is marked to be fixed.',
            'archive' => 'Look for an archived copy',
            'home' => 'Go to the front page',
            'missing_h' => 'This short link does not exist',
            'missing_p' => 'There is no short link with that keyword.',
            'ok' => 'OK',
            'redirected' => 'Redirected',
            'broken' => 'Broken',
            'server' => 'Server error',
            'timeout' => 'Timed out',
            'dns' => 'DNS failure',
            'tls' => 'TLS error',
            'unverified' => 'Could not verify',
            'refused' => 'Refused address',
            'retry' => 'Retrying',
            'ignored' => 'Ignored',
            'unchecked' => 'Not checked',
            'token' => 'Scheduler token',
            'token_set' => 'A scheduler token is set.',
            'token_help' => 'Call https://example.com/s/yourls-loader.php?lc=cron&token=… and repeat while done is false. Use your own YOURLS_SITE. The token is shown only when you set it.',
        ],
        'sv' => [
            'title' => 'Länkkontroll',
            'intro' => 'Målen kontrolleras i små omgångar. En länk markeras som trasig först efter upprepade fel. En privat adress avvisas.',
            'status' => 'Status',
            'keyword' => 'Nyckelord',
            'link_title' => 'Titel',
            'target' => 'Mål',
            'final' => 'Slutadress',
            'clicks' => 'Klick',
            'checked' => 'Senast kontrollerad',
            'actions' => 'Åtgärder',
            'filter' => 'Visa',
            'all' => 'Alla',
            'check' => 'Kontrollera nu',
            'check_all' => 'Kontrollera en omgång',
            'ignore' => 'Ignorera',
            'unignore' => 'Sluta ignorera',
            'update' => 'Uppdatera mål',
            'accept' => 'Använd slutadressen',
            'export' => 'Ladda ner CSV',
            'save' => 'Spara inställningar',
            'settings' => 'Inställningar',
            'interval' => 'Dagar mellan hela kontroller',
            'batch' => 'Länkar per omgång',
            'email' => 'E-post för nya fel',
            'webhook' => 'Webhook-adress',
            'repeat' => 'Upprepa samma fel varje körning',
            'visitor' => 'Visa en sida i stället för att skicka vidare en trasig länk',
            'unknown' => 'Okända nyckelord',
            'unknown_default' => 'Låt YOURLS vanliga beteende vara kvar',
            'unknown_page' => 'Visa en sida',
            'unknown_front' => 'Skicka vidare till förstasidan',
            'wayback' => 'Sök en kopia på archive.org när en länk är trasig',
            'empty' => 'Inga länkar matchar filtret.',
            'broken_h' => 'Den här korta länken fungerar inte',
            'broken_p' => 'Sidan den pekar på kunde inte öppnas. Den är markerad för att rättas.',
            'archive' => 'Sök en arkiverad kopia',
            'home' => 'Till förstasidan',
            'missing_h' => 'Den här korta länken finns inte',
            'missing_p' => 'Det finns ingen kort länk med det nyckelordet.',
            'ok' => 'OK',
            'redirected' => 'Omdirigerad',
            'broken' => 'Trasig',
            'server' => 'Serverfel',
            'timeout' => 'Tidsgräns',
            'dns' => 'DNS-fel',
            'tls' => 'TLS-fel',
            'unverified' => 'Kunde inte kontrolleras',
            'refused' => 'Avvisad adress',
            'retry' => 'Prövas igen',
            'ignored' => 'Ignorerad',
            'unchecked' => 'Inte kontrollerad',
            'token' => 'Token för schemaläggning',
            'token_set' => 'En token för schemaläggning är satt.',
            'token_help' => 'Anropa https://example.com/s/yourls-loader.php?lc=cron&token=… och upprepa medan done är false. Byt ut adressen mot din egen YOURLS_SITE. Token visas bara när du sätter den.',
        ],
    ];

    return $strings[$lang][$key] ?? $strings['en'][$key] ?? $key;
}

function lc_status_label(string $status, ?string $lang = null): string
{
    return lc_t($status, $lang);
}

/**
 * @return array<string, string>
 */
function lc_colors(): array
{
    if (function_exists('fpt_active_theme')) {
        $theme = fpt_active_theme();
        if (is_array($theme) && is_array($theme['colors'] ?? null)) {
            return $theme['colors'];
        }
    }

    return [
        'background' => '#ffffff',
        'surface' => '#f3f1ea',
        'text' => '#1a1a1a',
        'accent' => '#0a2f66',
        'accent_text' => '#ffffff',
        'border' => '#1a1a1a',
        'focus' => '#0a2f66',
    ];
}

function lc_css(): string
{
    $c = lc_colors();
    $bg = (string) $c['background'];
    $surface = (string) ($c['surface'] ?? $bg);
    $text = (string) $c['text'];
    $accent = (string) $c['accent'];
    $accentText = (string) ($c['accent_text'] ?? '#ffffff');
    $border = (string) $c['border'];
    $focus = (string) ($c['focus'] ?? $accent);

    return '.lc{color:' . $text . ';background:' . $bg . ';font:1.125rem/1.5 Georgia,serif;max-width:76rem}'
        . '.lc h1,.lc h2{color:' . $text . ';line-height:1.3}.lc p,.lc td,.lc th{overflow-wrap:anywhere}'
        . '.lc a:any-link{color:' . $accent . '}'
        . '.lc button,.lc input,.lc select{font:inherit;color:' . $text . ';background:' . $bg . '}'
        . '.lc input[type="text"],.lc input[type="url"],.lc input[type="email"],.lc input[type="number"],.lc input[type="password"],.lc select{display:block;width:min(100%,28rem);min-height:44px;border:2px solid ' . $border . ';border-radius:4px;padding:.4rem .6rem;margin:.25rem 0 .75rem}'
        . '.lc input[type="checkbox"]{width:1.25rem;height:1.25rem;min-height:1.25rem;accent-color:' . $accent . '}'
        . '.lc button,.lc a.lc-button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;min-width:44px;margin:.25rem .4rem .25rem 0;padding:.5rem 1rem;border:3px solid ' . $border . ';border-radius:4px;background:' . $accent . ';color:' . $accentText . ';text-decoration:none;cursor:pointer}'
        . '.lc table{border-collapse:collapse;width:100%;background:' . $bg . '}'
        . '.lc th,.lc td{border:2px solid ' . $border . ';padding:.5rem;text-align:left;vertical-align:top}'
        . '.lc th a:any-link{color:' . $text . ';font-weight:700}'
        . '.lc .lc-badge{display:inline-block;padding:.15rem .4rem;border:2px solid ' . $border . ';background:' . $surface . ';color:' . $text . ';font-weight:700}'
        . '.lc :focus{outline:none}.lc :focus-visible{outline:3px solid ' . $focus . ';outline-offset:3px}'
        . '.lc-skip{position:absolute;left:-999px;background:' . $bg . ';color:' . $text . ';padding:.5rem 1rem}'
        . '.lc-skip:focus{left:1rem;top:1rem;z-index:1;outline:3px solid ' . $focus . ';outline-offset:3px}'
        . '.lc-scroll{overflow:auto;max-width:100%}'
        . '@media (prefers-reduced-motion: reduce){.lc *{animation:none !important;transition:none !important}}';
}

function lc_badge(string $status, ?string $lang = null): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<span class="lc-badge">' . $h(lc_status_label($status, $lang)) . '</span>';
}

/**
 * @param list<array<string, mixed>> $rows
 * @return list<array<string, mixed>>
 */
function lc_sort_rows(array $rows, string $sort, string $dir): array
{
    $allowed = ['status', 'keyword', 'title', 'url', 'clicks', 'last_checked'];
    if (!in_array($sort, $allowed, true)) {
        $sort = 'keyword';
    }
    $factor = strtolower($dir) === 'desc' ? -1 : 1;
    usort($rows, static function (array $a, array $b) use ($sort, $factor): int {
        $left = $a[$sort] ?? '';
        $right = $b[$sort] ?? '';
        if (is_int($left) || is_int($right)) {
            return ((int) $left <=> (int) $right) * $factor;
        }

        return strcasecmp((string) $left, (string) $right) * $factor;
    });

    return $rows;
}

/**
 * @param array<string, mixed> $model
 */
function lc_render_admin(array $model): string
{
    $lang = (string) ($model['lang'] ?? 'en');
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $action = (string) ($model['action'] ?? '');
    $nonce = (string) ($model['nonce'] ?? '');
    $settings = is_array($model['settings'] ?? null) ? $model['settings'] : lc_settings();
    $hidden = '<input type="hidden" name="nonce" value="' . $h($nonce) . '">';
    $alerts = '';
    foreach ((array) ($model['errors'] ?? []) as $error) {
        if (is_array($error)) {
            $alerts .= '<p role="alert">' . $h((string) ($error['message'] ?? '')) . '</p>';
        }
    }
    if (!empty($model['new_token'])) {
        $alerts .= '<p role="status">' . $h((string) $model['new_token']) . '</p>';
    }
    $sort = (string) ($model['sort'] ?? 'keyword');
    $dir = (string) ($model['dir'] ?? 'asc');
    $filter = (string) ($model['filter'] ?? 'all');
    $rows = '';
    foreach ((array) ($model['rows'] ?? []) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $keyword = (string) ($row['keyword'] ?? '');
        $status = (string) ($row['status'] ?? 'unchecked');
        $checked = (int) ($row['last_checked'] ?? 0);
        $rows .= '<tr><td>' . lc_badge($status, $lang) . '</td><th scope="row">' . $h($keyword) . '</th>'
            . '<td>' . $h((string) ($row['title'] ?? '')) . '</td>'
            . '<td>' . $h((string) ($row['url'] ?? '')) . '</td>'
            . '<td>' . $h((string) ($row['final_url'] ?? '')) . '</td>'
            . '<td>' . $h((string) ($row['clicks'] ?? 0)) . '</td>'
            . '<td>' . $h($checked > 0 ? gmdate('Y-m-d H:i', $checked) . ' UTC' : '') . '</td><td>'
            . '<form method="post" action="' . $h($action) . '">' . $hidden . '<input type="hidden" name="lc_form" value="check"><input type="hidden" name="keyword" value="' . $h($keyword) . '"><button type="submit">' . $h(lc_t('check', $lang)) . '</button></form>'
            . '<form method="post" action="' . $h($action) . '">' . $hidden . '<input type="hidden" name="lc_form" value="' . ($status === 'ignored' ? 'unignore' : 'ignore') . '"><input type="hidden" name="keyword" value="' . $h($keyword) . '"><button type="submit">' . $h(lc_t($status === 'ignored' ? 'unignore' : 'ignore', $lang)) . '</button></form>'
            . '<form method="post" action="' . $h($action) . '">' . $hidden . '<input type="hidden" name="lc_form" value="update"><input type="hidden" name="keyword" value="' . $h($keyword) . '"><label for="lc-url-' . $h($keyword) . '">' . $h(lc_t('target', $lang)) . '</label><input id="lc-url-' . $h($keyword) . '" name="url" type="url" value="' . $h((string) ($row['url'] ?? '')) . '"><button type="submit">' . $h(lc_t('update', $lang)) . '</button></form>';
        if ($status === 'redirected' && !empty($row['permanent'])) {
            $rows .= '<form method="post" action="' . $h($action) . '">' . $hidden . '<input type="hidden" name="lc_form" value="accept"><input type="hidden" name="keyword" value="' . $h($keyword) . '"><button type="submit">' . $h(lc_t('accept', $lang)) . '</button></form>';
        }
        $rows .= '</td></tr>';
    }
    if ($rows === '') {
        $rows = '<tr><td colspan="8">' . $h(lc_t('empty', $lang)) . '</td></tr>';
    }
    $statuses = ['all', 'broken', 'redirected', 'unverified', 'server', 'timeout', 'dns', 'tls', 'refused', 'retry', 'ok', 'ignored', 'unchecked'];
    $options = '';
    foreach ($statuses as $status) {
        $options .= '<option value="' . $h($status) . '"' . ($filter === $status ? ' selected' : '') . '>' . $h($status === 'all' ? lc_t('all', $lang) : lc_status_label($status, $lang)) . '</option>';
    }
    $sortLink = static function (string $column) use ($h, $action, $sort, $dir, $lang): string {
        $next = ($sort === $column && $dir !== 'desc') ? 'desc' : 'asc';
        $href = $action . (str_contains($action, '?') ? '&' : '?') . 'sort=' . rawurlencode($column) . '&dir=' . $next;

        return '<a href="' . $h($href) . '">' . $h(lc_t($column === 'url' ? 'target' : ($column === 'last_checked' ? 'checked' : ($column === 'title' ? 'link_title' : $column)), $lang)) . '</a>';
    };
    $unknown = (string) ($settings['unknown'] ?? 'default');

    return '<section class="lc" lang="' . $h($lang) . '"><style>' . lc_css() . '</style>'
        . '<h1 id="lc-title">' . $h(lc_t('title', $lang)) . '</h1><p>' . $h(lc_t('intro', $lang)) . '</p>' . $alerts
        . '<form method="get" action="' . $h($action) . '"><p><label for="lc-filter">' . $h(lc_t('filter', $lang)) . '</label><select id="lc-filter" name="filter">' . $options . '</select><button type="submit">' . $h(lc_t('filter', $lang)) . '</button></p></form>'
        . '<form method="post" action="' . $h($action) . '">' . $hidden . '<input type="hidden" name="lc_form" value="batch"><button type="submit">' . $h(lc_t('check_all', $lang)) . '</button></form>'
        . '<p><a class="lc-button" href="' . $h($action . (str_contains($action, '?') ? '&' : '?') . 'lc_export=1&nonce=' . rawurlencode($nonce)) . '">' . $h(lc_t('export', $lang)) . '</a></p>'
        . '<div class="lc-scroll" tabindex="0" role="region" aria-labelledby="lc-title"><table><caption>' . $h(lc_t('title', $lang)) . '</caption><thead><tr>'
        . '<th scope="col" aria-sort="' . $h($sort === 'status' ? ($dir === 'desc' ? 'descending' : 'ascending') : 'none') . '">' . $sortLink('status') . '</th>'
        . '<th scope="col">' . $sortLink('keyword') . '</th><th scope="col">' . $sortLink('title') . '</th><th scope="col">' . $sortLink('url') . '</th>'
        . '<th scope="col">' . $h(lc_t('final', $lang)) . '</th><th scope="col">' . $sortLink('clicks') . '</th><th scope="col">' . $sortLink('last_checked') . '</th><th scope="col">' . $h(lc_t('actions', $lang)) . '</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
        . '<form method="post" action="' . $h($action) . '"><fieldset><legend>' . $h(lc_t('settings', $lang)) . '</legend>' . $hidden
        . '<input type="hidden" name="lc_form" value="settings">'
        . '<p><label for="lc-interval">' . $h(lc_t('interval', $lang)) . '</label><input id="lc-interval" name="interval" type="number" min="1" max="90" value="' . $h((string) max(1, (int) (($settings['interval'] ?? 604800) / 86400))) . '"></p>'
        . '<p><label for="lc-batch">' . $h(lc_t('batch', $lang)) . '</label><input id="lc-batch" name="batch" type="number" min="1" max="100" value="' . $h((string) ($settings['batch'] ?? 20)) . '"></p>'
        . '<p><label for="lc-email">' . $h(lc_t('email', $lang)) . '</label><input id="lc-email" name="email" type="email" value="' . $h((string) ($settings['email'] ?? '')) . '" autocomplete="off"></p>'
        . '<p><label for="lc-webhook">' . $h(lc_t('webhook', $lang)) . '</label><input id="lc-webhook" name="webhook" type="url" value="' . $h((string) ($settings['webhook'] ?? '')) . '"></p>'
        . '<p><label for="lc-token">' . $h(lc_t('token', $lang)) . '</label><input id="lc-token" name="token" type="password" value="" autocomplete="new-password"></p>'
        . '<p>' . $h(!empty($settings['token_set']) || (defined('YOURLS_LINK_CHECK_TOKEN') && YOURLS_LINK_CHECK_TOKEN !== '') ? lc_t('token_set', $lang) : lc_t('token_help', $lang)) . '</p>'
        . '<p><label for="lc-unknown">' . $h(lc_t('unknown', $lang)) . '</label><select id="lc-unknown" name="unknown">'
        . '<option value="default"' . ($unknown === 'default' ? ' selected' : '') . '>' . $h(lc_t('unknown_default', $lang)) . '</option>'
        . '<option value="page"' . ($unknown === 'page' ? ' selected' : '') . '>' . $h(lc_t('unknown_page', $lang)) . '</option>'
        . '<option value="front"' . ($unknown === 'front' ? ' selected' : '') . '>' . $h(lc_t('unknown_front', $lang)) . '</option></select></p>'
        . '<p><label><input type="checkbox" name="repeat" value="1"' . (!empty($settings['repeat_notifications']) ? ' checked' : '') . '> ' . $h(lc_t('repeat', $lang)) . '</label></p>'
        . '<p><label><input type="checkbox" name="visitor_broken" value="1"' . (!empty($settings['visitor_broken']) ? ' checked' : '') . '> ' . $h(lc_t('visitor', $lang)) . '</label></p>'
        . '<p><label><input type="checkbox" name="wayback" value="1"' . (!empty($settings['wayback']) ? ' checked' : '') . '> ' . $h(lc_t('wayback', $lang)) . '</label></p>'
        . '<button type="submit">' . $h(lc_t('save', $lang)) . '</button></fieldset></form></section>';
}

/**
 * @param array<string, mixed> $model
 */
function lc_render_broken(array $model): string
{
    $lang = (string) ($model['lang'] ?? 'en');
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $archive = (string) ($model['archive_url'] ?? '');
    $home = (string) ($model['home'] ?? '/');
    $extra = $archive !== '' ? '<p><a href="' . $h($archive) . '">' . $h(lc_t('archive', $lang)) . '</a></p>' : '';

    return lc_public_document(lc_t('broken_h', $lang), '<h1>' . $h(lc_t('broken_h', $lang)) . '</h1><p>' . $h(lc_t('broken_p', $lang)) . '</p>' . $extra . '<p><a href="' . $h($home) . '">' . $h(lc_t('home', $lang)) . '</a></p>', $lang);
}

/**
 * @param array<string, mixed> $model
 */
function lc_render_missing(array $model): string
{
    $lang = (string) ($model['lang'] ?? 'en');
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $home = (string) ($model['home'] ?? '/');

    return lc_public_document(lc_t('missing_h', $lang), '<h1>' . $h(lc_t('missing_h', $lang)) . '</h1><p>' . $h(lc_t('missing_p', $lang)) . '</p><p><a href="' . $h($home) . '">' . $h(lc_t('home', $lang)) . '</a></p>', $lang);
}

function lc_public_document(string $title, string $body, ?string $lang = null): string
{
    $lang ??= lc_lang();
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<!DOCTYPE html><html lang="' . $h($lang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . $h($title) . '</title><style>' . lc_css() . '</style></head><body>'
        . '<a class="lc-skip" href="#lc-main">' . $h($lang === 'sv' ? 'Hoppa till innehållet' : 'Skip to content') . '</a>'
        . '<main id="lc-main" class="lc" lang="' . $h($lang) . '">' . $body . '</main></body></html>';
}

/**
 * @param list<array<string, mixed>> $rows
 */
function lc_csv(array $rows): string
{
    $lines = ['status,keyword,title,target,final_url,clicks,last_checked'];
    foreach ($rows as $row) {
        $cells = [
            (string) ($row['status'] ?? ''),
            (string) ($row['keyword'] ?? ''),
            (string) ($row['title'] ?? ''),
            (string) ($row['url'] ?? ''),
            (string) ($row['final_url'] ?? ''),
            (string) ($row['clicks'] ?? 0),
            (string) ($row['last_checked'] ?? 0),
        ];
        $lines[] = implode(',', array_map('lc_csv_cell', $cells));
    }

    return implode("\n", $lines) . "\n";
}

function lc_csv_cell(string $value): string
{
    if (preg_match('/^[=+\-@]/', $value)) {
        $value = "'" . $value;
    }

    return '"' . str_replace('"', '""', $value) . '"';
}

/**
 * @param list<array<string, mixed>> $links
 * @return list<array<string, mixed>>
 */
function lc_admin_rows(array $links, string $filter): array
{
    $rows = [];
    foreach ($links as $link) {
        $check = lc_check_row((string) $link['keyword']);
        $row = array_merge($link, $check);
        if ($filter !== 'all' && (string) $row['status'] !== $filter) {
            continue;
        }
        $rows[] = $row;
    }

    return $rows;
}
