<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailjet\Client;

use Enhavo\Component\Mailjet\Exception\RequestException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class MailjetClient
{
    public const API_ENDPOINT = 'https://api.mailjet.com/';

    public const LIST_ACTION_ADD_FORCE = 'addforce';
    public const LIST_ACTION_ADD_NO_FORCE = 'addnoforce';
    public const LIST_ACTION_REMOVE = 'remove';
    public const LIST_ACTION_UNSUBSCRIBE = 'unsub';

    private readonly LoggerInterface $logger;
    private readonly string $endpoint;

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly string $apiKey,
        private readonly string $apiSecret,
        ?LoggerInterface $logger = null,
        ?string $endpoint = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
        $this->endpoint = rtrim($endpoint ?? self::API_ENDPOINT, '/').'/';
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function createContact(string $email, array $data = []): array
    {
        $response = $this->request('POST', 'v3/REST/contact', array_merge($data, ['Email' => $email]));

        return $response['Data'][0] ?? [];
    }

    public function getContact(int|string $idOrEmail): ?array
    {
        try {
            $response = $this->request('GET', sprintf('v3/REST/contact/%s', rawurlencode((string) $idOrEmail)));
        } catch (RequestException $exception) {
            if (404 === $exception->getCode()) {
                return null;
            }
            throw $exception;
        }

        return $response['Data'][0] ?? null;
    }

    public function getContactLists(int|string $idOrEmail): array
    {
        $response = $this->request('GET', sprintf('v3/REST/contact/%s/getcontactslists', rawurlencode((string) $idOrEmail)));

        return $response['Data'] ?? [];
    }

    public function manageContactLists(int|string $idOrEmail, array $lists): array
    {
        $response = $this->request('POST', sprintf('v3/REST/contact/%s/managecontactslists', rawurlencode((string) $idOrEmail)), [
            'ContactsLists' => $lists,
        ]);

        return $response['Data'] ?? [];
    }

    public function addContactToList(int|string $idOrEmail, int|string $listId, string $action = self::LIST_ACTION_ADD_NO_FORCE): array
    {
        return $this->manageContactLists($idOrEmail, [['Action' => $action, 'ListID' => $listId]]);
    }

    public function removeContactFromList(int|string $idOrEmail, int|string $listId): array
    {
        return $this->manageContactLists($idOrEmail, [['Action' => self::LIST_ACTION_REMOVE, 'ListID' => $listId]]);
    }

    public function getLists(array $query = []): array
    {
        $response = $this->request('GET', 'v3/REST/contactslist', [], $query);

        return $response['Data'] ?? [];
    }

    public function deleteContact(int|string $id): void
    {
        $this->request('DELETE', sprintf('v4/contacts/%s', rawurlencode((string) $id)));
    }

    public function request(string $method, string $path, array $data = [], array $query = []): ?array
    {
        $method = strtoupper($method);
        $this->logger->info(sprintf('Mailjet request via "%s" on "%s"', $method, $path), ['request' => $data]);

        $options = [
            'base_uri' => $this->endpoint,
            'auth_basic' => [$this->apiKey, $this->apiSecret],
            'headers' => ['Accept' => 'application/json'],
        ];

        if (!empty($data)) {
            $options['json'] = $data;
        }

        if (!empty($query)) {
            $options['query'] = $query;
        }

        try {
            $response = $this->client->request($method, ltrim($path, '/'), $options);
            $content = $response->getContent();
        } catch (HttpExceptionInterface $exception) {
            $statusCode = $exception->getResponse()->getStatusCode();
            $error = json_decode($exception->getResponse()->getContent(false), true);
            $error = is_array($error) ? $error : null;
            $message = $error['ErrorMessage'] ?? $error['ErrorInfo'] ?? $exception->getMessage();
            $this->logger->error(sprintf('Mailjet request failed with status %s: %s', $statusCode, $message), ['response' => $error]);

            throw new RequestException($message, $statusCode, $exception, $error);
        } catch (ExceptionInterface $exception) {
            $this->logger->error(sprintf('Mailjet request failed: %s', $exception->getMessage()));

            throw new RequestException($exception->getMessage(), 0, $exception);
        }

        if ('' === $content) {
            return null;
        }

        $result = json_decode($content, true);
        $this->logger->info('Mailjet response data.', ['response' => $result]);

        return is_array($result) ? $result : null;
    }
}
