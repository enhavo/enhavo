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

function error(int $status, string $message): void
{
    respond($status, ['ErrorInfo' => '', 'ErrorMessage' => $message, 'StatusCode' => $status]);
}

function data(int $status, array $data): void
{
    respond($status, ['Count' => count($data), 'Data' => $data, 'Total' => count($data)]);
}

// check auth
if ('Basic '.base64_encode('key:secret') !== ($_SERVER['HTTP_AUTHORIZATION'] ?? null)) {
    error(401, 'API key authentication/authorization failure.');
}

$contact = ['ID' => 42, 'Email' => 'john.doe@example.org'];

if ('POST' === $method && '/v3/REST/contact' === $path) {
    if ('exists@example.org' === $body['Email']) {
        error(400, 'MJ18 A Contact resource with value "exists@example.org" for Email already exists.');
    }
    data(201, [array_merge($body, ['ID' => 42])]);
} elseif ('GET' === $method && in_array($path, ['/v3/REST/contact/42', '/v3/REST/contact/john.doe@example.org'])) {
    data(200, [$contact]);
} elseif ('POST' === $method && '/v3/REST/contact/42/managecontactslists' === $path) {
    data(201, [$body]);
} elseif ('GET' === $method && '/v3/REST/contact/42/getcontactslists' === $path) {
    data(200, [['ListID' => 7, 'IsUnsub' => false]]);
} elseif ('GET' === $method && '/v3/REST/contactslist' === $path) {
    respond(200, ['Count' => 1, 'Data' => [['ID' => 7, 'Name' => 'Newsletter']], 'Total' => 1, 'Query' => $_GET]);
} elseif ('DELETE' === $method && '/v4/contacts/42' === $path) {
    respond(200);
} elseif ('GET' === $method && '/server/error-500' === $path) {
    respond(500);
}

error(404, 'Object not found');
