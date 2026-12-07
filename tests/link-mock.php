<?php

declare(strict_types=1);

$path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
header('X-Request-Method: ' . (string) ($_SERVER['REQUEST_METHOD'] ?? ''));
if ($path === '/ok') {
    http_response_code(200);
    echo 'ok';
    return;
}
if ($path === '/missing') {
    http_response_code(404);
    echo 'missing';
    return;
}
if ($path === '/gone') {
    http_response_code(410);
    echo 'gone';
    return;
}
if ($path === '/move') {
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '127.0.0.1');
    header('Location: http://' . $host . '/ok', true, 301);
    return;
}
if ($path === '/err') {
    http_response_code(500);
    echo 'err';
    return;
}
if ($path === '/nope') {
    http_response_code(403);
    echo 'nope';
    return;
}
if ($path === '/trap') {
    header('Location: http://10.1.1.1/secret', true, 302);
    return;
}
if ($path === '/slow') {
    sleep(3);
    http_response_code(200);
    echo 'slow';
    return;
}
http_response_code(404);
echo 'no';
