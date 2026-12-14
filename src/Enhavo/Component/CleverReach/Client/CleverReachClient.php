<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\CleverReach\Client;

use Enhavo\Component\CleverReach\Exception\AuthorizeException;
use Enhavo\Component\CleverReach\Exception\RequestException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CleverReachClient
{
    public const API_ENDPOINT = 'https://rest.cleverreach.com';

    private readonly LoggerInterface $logger;
    private readonly string $endpoint;
    private ?string $accessToken = null;

    public function __construct(
        private readonly HttpClientInterface $client,
        ?LoggerInterface $logger = null,
        ?string $endpoint = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
        $this->endpoint = $endpoint ?? self::API_ENDPOINT;
    }

    /**
     * Creates a new access token.
     *
     * @throws AuthorizeException
     */
    public function authorize(string $clientId, string $clientSecret): bool
    {
        try {
            $response = $this->client->request('POST', '/oauth/token.php', [
                'base_uri' => $this->endpoint,
                'auth_basic' => [$clientId, $clientSecret],
                'headers' => ['Accept' => 'application/json'],
                'json' => ['grant_type' => 'client_credentials'],
            ]);
            $data = json_decode($response->getContent(), true);
        } catch (ExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new AuthorizeException($e->getMessage(), 0, $e);
        }

        if (!isset($data['access_token'])) {
            throw new AuthorizeException('Access token was not provided');
        }

        $this->accessToken = $data['access_token'];

        return true;
    }

    public function getAccessToken(): ?string
    {
        return $this->accessToken;
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function createSubscriber(
        string $email,
        int $groupId,
        bool $active = false,
        array $attributes = [],
        array $globalAttributes = [],
        array $tags = [],
    ) {
        $now = time();

        return $this->request(
            'post',
            "/v3/groups.json/{$groupId}/receivers",
            [
                'email' => $email,
                'registered' => $now,
                'activated' => $active ? $now : 0,
                'attributes' => $attributes,
                'global_attributes' => $globalAttributes,
                'tags' => $tags,
            ]
        );
    }

    public function updateSubscriber(
        string $email,
        int $groupId,
        array $attributes = [],
        array $globalAttributes = [],
        array $tags = [],
    ) {
        return $this->request(
            'put',
            "/v3/groups.json/{$groupId}/receivers/{$email}",
            [
                'attributes' => $attributes,
                'global_attributes' => $globalAttributes,
                'tags' => $tags,
            ]
        );
    }

    public function activateSubscriber($email, int $groupId)
    {
        return $this->request('put', "/v3/groups.json/{$groupId}/receivers/{$email}/activate");
    }

    public function getSubscriber(string $email, ?int $groupId = null)
    {
        if ($groupId) {
            return $this->request('get', "/v3/groups.json/{$groupId}/receivers/{$email}");
        }

        return $this->request('get', "/v3/receivers.json/{$email}");
    }

    public function setSubscriberStatus(string $email, int $groupId, $active = true)
    {
        if ($active) {
            return $this->request('put', "/v3/groups.json/{$groupId}/receivers/{$email}/activate");
        }

        return $this->request('put', "/v3/groups.json/{$groupId}/receivers/{$email}/deactivate");
    }

    public function triggerDoubleOptInEmail(string $email, int $formId, array $options = [])
    {
        return $this->request(
            'post',
            "/v3/forms.json/{$formId}/send/activate",
            [
                'email' => $email,
                'doidata' => array_merge(
                    [
                        'user_ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                        'referer' => $_SERVER['HTTP_REFERER'] ?? 'http://localhost',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'FakeAgent/2.0 (Ubuntu/Linux)',
                    ],
                    $options
                ),
            ]
        );
    }

    public function triggerDoubleOptOutEmail(string $email, int $formId, array $options = [])
    {
        return $this->request(
            'post',
            "/v3/forms.json/{$formId}/send/deactivate",
            [
                'email' => $email,
                'doidata' => array_merge(
                    [
                        'user_ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                        'referer' => $_SERVER['HTTP_REFERER'] ?? 'http://localhost',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'FakeAgent/2.0 (Ubuntu/Linux)',
                    ],
                    $options
                ),
            ]
        );
    }

    public function deleteSubscriber(string $email, int $groupId)
    {
        return $this->request('delete', "/v3/groups.json/{$groupId}/receivers/{$email}");
    }

    public function getGroups()
    {
        return $this->request('get', '/v3/groups.json');
    }

    public function getGroup(int $groupId)
    {
        return $this->request('get', "/v3/groups.json/{$groupId}");
    }

    /**
     * Sends a request to the API and returns the decoded response. A 404 response is returned and not thrown.
     *
     * @throws RequestException
     */
    public function request(string $method, string $path, array $data = []): mixed
    {
        $this->logger->info("Request via \"{$method}\" on \"{$path}\"", empty($data) ? [] : ['request' => $data]);

        try {
            $response = $this->client->request(strtoupper($method), $path, [
                'base_uri' => $this->endpoint,
                'headers' => [
                    'Authorization' => "Bearer {$this->accessToken}",
                    'Accept' => 'application/json',
                ],
                'json' => $data,
            ]);
            $result = json_decode($response->getContent(), true);
        } catch (ClientExceptionInterface $e) {
            if (404 !== $e->getResponse()->getStatusCode()) {
                $this->logger->error($e->getMessage());
                throw new RequestException($e->getMessage(), $e->getResponse()->getStatusCode(), $e);
            }
            $result = json_decode($e->getResponse()->getContent(false), true);
        } catch (ExceptionInterface $e) {
            $this->logger->error($e->getMessage());
            throw new RequestException($e->getMessage(), 0, $e);
        }

        $this->logger->info('Response data.', ['response' => $result]);

        return $result;
    }
}
