<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// check auth
if ('Bearer s3cr3t_acc3ss_token' != ($_SERVER['HTTP_AUTHORIZATION'] ?? null)) {
    header('HTTP/1.1 403 Access Denied');
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['REQUEST_URI'];
$body = json_decode(file_get_contents('php://input'), true);

header('Content-Type: application/json');

if ('POST' === $method && '/v3/groups.json/123/receivers' === $path) {
    echo json_encode(array_merge($body, ['id' => 1]));
} elseif ('GET' === $method && '/v3/groups.json/123/receivers/john.doe@example.org' === $path) {
    echo json_encode(['id' => 1, 'email' => 'john.doe@example.org']);
} elseif ('PUT' === $method && preg_match('#^/v3/groups.json/123/receivers/john.doe@example.org/(activate|deactivate)$#', $path)) {
    echo json_encode(true);
} elseif ('DELETE' === $method && '/v3/groups.json/123/receivers/john.doe@example.org' === $path) {
    echo json_encode(true);
} else {
    http_response_code(404);
    echo json_encode(['error' => ['code' => 404, 'message' => 'Not Found: invalid receiver']]);
}
