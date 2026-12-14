<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

$method = $_SERVER['REQUEST_METHOD'];
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$body = json_decode(file_get_contents('php://input'), true);

if ('/ready' === $path) {
    return;
}

header('Content-Type: application/json');

function respond(int $status, ?array $data = null): void
{
    http_response_code($status);
    if (null !== $data) {
        echo json_encode($data);
    }
    exit;
}

// check auth (user is ignored by mailchimp)
if ('Basic '.base64_encode('enhavo:secret-us6') !== ($_SERVER['HTTP_AUTHORIZATION'] ?? null)) {
    respond(401, ['title' => 'API Key Invalid', 'status' => 401, 'detail' => 'Your API key may be invalid.']);
}

$member = '/3.0/lists/list1/members/'.md5('john.doe@example.org');

if ('GET' === $method && '/3.0/ping' === $path) {
    respond(200, ['health_status' => 'Everything\'s Chimpy!']);
} elseif ('GET' === $method && '/3.0/lists' === $path) {
    respond(200, ['lists' => [['id' => 'list1']], 'query' => $_GET]);
} elseif ('GET' === $method && '/3.0/lists/list1' === $path) {
    respond(200, ['id' => 'list1', 'name' => 'Newsletter']);
} elseif ('POST' === $method && '/3.0/lists/list1/members' === $path) {
    respond(200, array_merge($body, ['id' => md5(strtolower($body['email_address']))]));
} elseif ('PUT' === $method && $member === $path) {
    respond(200, array_merge($body, ['id' => md5('john.doe@example.org'), 'status' => 'subscribed']));
} elseif ('PATCH' === $method && $member === $path) {
    respond(200, array_merge($body, ['id' => md5('john.doe@example.org')]));
} elseif ('GET' === $method && $member === $path) {
    respond(200, ['id' => md5('john.doe@example.org'), 'email_address' => 'john.doe@example.org']);
} elseif ('DELETE' === $method && $member === $path) {
    respond(204);
} elseif ('POST' === $method && $member.'/actions/delete-permanent' === $path) {
    respond(204);
} elseif ('GET' === $method && '/3.0/server/error-500' === $path) {
    respond(500);
}

respond(404, ['title' => 'Resource Not Found', 'status' => 404, 'detail' => 'The requested resource could not be found.']);
