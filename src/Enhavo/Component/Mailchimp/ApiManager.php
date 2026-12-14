<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailchimp;

use Enhavo\Component\Mailchimp\Exception\ConfigurationException;
use Enhavo\Component\Mailchimp\Exception\RequestException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ApiManager implements ApiManagerInterface
{
    public const API_ENDPOINT = 'https://%s.api.mailchimp.com/3.0/';

    private readonly HttpClientInterface $client;
    private readonly LoggerInterface $logger;
    private readonly string $endpoint;

    /**
     * @param string      $apiKey   the Mailchimp API key, e.g. "abc123-us6"
     * @param string|null $server   the server prefix, e.g. "us6". Will be read from the API key if not given
     * @param string|null $endpoint custom endpoint, e.g. for testing. Overrides the server
     */
    public function __construct(
        private readonly string $apiKey,
        ?string $server = null,
        ?HttpClientInterface $client = null,
        ?LoggerInterface $logger = null,
        ?string $endpoint = null,
    ) {
        $this->client = $client ?? HttpClient::create();
        $this->logger = $logger ?? new NullLogger();
        $this->endpoint = rtrim($endpoint ?? sprintf(self::API_ENDPOINT, $server ?? self::getServerFromApiKey($apiKey)), '/').'/';
    }

    public static function getServerFromApiKey(string $apiKey): string
    {
        $position = strrpos($apiKey, '-');
        if (false === $position || $position === strlen($apiKey) - 1) {
            throw new ConfigurationException('Can\'t determine the server prefix from the API key. Pass the server explicitly.');
        }

        return substr($apiKey, $position + 1);
    }

    public static function getSubscriberHash(string $email): string
    {
        return md5(strtolower(trim($email)));
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function ping(): array
    {
        return $this->request('GET', 'ping') ?? [];
    }

    public function getLists(array $query = []): array
    {
        return $this->request('GET', 'lists', [], $query) ?? [];
    }

    public function getList(string $listId): array
    {
        return $this->request('GET', sprintf('lists/%s', rawurlencode($listId))) ?? [];
    }

    public function getListMember(string $listId, string $email): ?array
    {
        try {
            return $this->request('GET', $this->getMemberPath($listId, $email));
        } catch (RequestException $exception) {
            if (404 === $exception->getCode()) {
                return null;
            }
            throw $exception;
        }
    }

    public function addListMember(string $listId, array $data): array
    {
        return $this->request('POST', sprintf('lists/%s/members', rawurlencode($listId)), $data) ?? [];
    }

    public function setListMember(string $listId, string $email, array $data): array
    {
        return $this->request('PUT', $this->getMemberPath($listId, $email), $data) ?? [];
    }

    public function updateListMember(string $listId, string $email, array $data): array
    {
        return $this->request('PATCH', $this->getMemberPath($listId, $email), $data) ?? [];
    }

    public function archiveListMember(string $listId, string $email): void
    {
        $this->request('DELETE', $this->getMemberPath($listId, $email));
    }

    public function deleteListMemberPermanent(string $listId, string $email): void
    {
        $this->request('POST', $this->getMemberPath($listId, $email).'/actions/delete-permanent');
    }

    public function request(string $method, string $path, array $data = [], array $query = []): ?array
    {
        $method = strtoupper($method);
        $this->logger->info(sprintf('Mailchimp request via "%s" on "%s"', $method, $path), ['request' => $data]);

        $options = [
            'base_uri' => $this->endpoint,
            'auth_basic' => ['enhavo', $this->apiKey],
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
            $message = $error['detail'] ?? $error['title'] ?? $exception->getMessage();
            $this->logger->error(sprintf('Mailchimp request failed with status %s: %s', $statusCode, $message), ['response' => $error]);

            throw new RequestException($message, $statusCode, $exception, $error);
        } catch (ExceptionInterface $exception) {
            $this->logger->error(sprintf('Mailchimp request failed: %s', $exception->getMessage()));

            throw new RequestException($exception->getMessage(), 0, $exception);
        }

        if ('' === $content) {
            return null;
        }

        $result = json_decode($content, true);
        $this->logger->info('Mailchimp response data.', ['response' => $result]);

        return is_array($result) ? $result : null;
    }

    private function getMemberPath(string $listId, string $email): string
    {
        return sprintf('lists/%s/members/%s', rawurlencode($listId), self::getSubscriberHash($email));
    }
}
