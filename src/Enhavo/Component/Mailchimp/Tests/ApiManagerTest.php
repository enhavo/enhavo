<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailchimp\Tests;

use Enhavo\Component\Mailchimp\ApiManager;
use Enhavo\Component\Mailchimp\Exception\ConfigurationException;
use Enhavo\Component\Mailchimp\Exception\RequestException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ApiManagerTest extends TestCase
{
    private array $requests = [];

    private function createInstance(array $responses, string $apiKey = 'secret-us6'): ApiManager
    {
        $this->requests = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$responses) {
            $this->requests[] = ['method' => $method, 'url' => $url, 'options' => $options];

            return array_shift($responses);
        });

        return new ApiManager($apiKey, null, $client);
    }

    private function json(array $data, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($data), ['http_code' => $status, 'response_headers' => ['content-type' => 'application/json']]);
    }

    public function testServerFromApiKey(): void
    {
        $manager = new ApiManager('abc-us21');
        $this->assertEquals('https://us21.api.mailchimp.com/3.0/', $manager->getEndpoint());

        $manager = new ApiManager('abc', 'eu1');
        $this->assertEquals('https://eu1.api.mailchimp.com/3.0/', $manager->getEndpoint());
    }

    public function testInvalidApiKey(): void
    {
        $this->expectException(ConfigurationException::class);
        new ApiManager('abc');
    }

    public function testPing(): void
    {
        $manager = $this->createInstance([$this->json(['health_status' => 'Everything\'s Chimpy!'])]);

        $this->assertEquals(['health_status' => 'Everything\'s Chimpy!'], $manager->ping());
        $this->assertEquals('GET', $this->requests[0]['method']);
        $this->assertEquals('https://us6.api.mailchimp.com/3.0/ping', $this->requests[0]['url']);
        $this->assertContains('Authorization: Basic '.base64_encode('enhavo:secret-us6'), $this->requests[0]['options']['headers']);
    }

    public function testSetListMember(): void
    {
        $manager = $this->createInstance([$this->json(['id' => 'hash', 'status' => 'subscribed'])]);

        $result = $manager->setListMember('list1', ' John.Doe@Example.org', [
            'email_address' => 'john.doe@example.org',
            'status_if_new' => 'subscribed',
        ]);

        $this->assertEquals('subscribed', $result['status']);
        $this->assertEquals('PUT', $this->requests[0]['method']);
        $this->assertEquals('https://us6.api.mailchimp.com/3.0/lists/list1/members/'.md5('john.doe@example.org'), $this->requests[0]['url']);
        $this->assertEquals(['email_address' => 'john.doe@example.org', 'status_if_new' => 'subscribed'], json_decode($this->requests[0]['options']['body'], true));
    }

    public function testGetListMember(): void
    {
        $manager = $this->createInstance([$this->json(['email_address' => 'john.doe@example.org'])]);

        $this->assertEquals(['email_address' => 'john.doe@example.org'], $manager->getListMember('list1', 'john.doe@example.org'));
    }

    public function testGetListMemberNotFound(): void
    {
        $manager = $this->createInstance([$this->json(['title' => 'Resource Not Found', 'status' => 404], 404)]);

        $this->assertNull($manager->getListMember('list1', 'john.doe@example.org'));
    }

    public function testRequestError(): void
    {
        $manager = $this->createInstance([$this->json(['title' => 'API Key Invalid', 'detail' => 'Your API key may be invalid.', 'status' => 401], 401)]);

        try {
            $manager->ping();
            $this->fail('Expected exception');
        } catch (RequestException $exception) {
            $this->assertEquals(401, $exception->getCode());
            $this->assertEquals('Your API key may be invalid.', $exception->getMessage());
            $this->assertEquals('API Key Invalid', $exception->response['title']);
        }
    }

    public function testArchiveListMember(): void
    {
        $manager = $this->createInstance([new MockResponse('', ['http_code' => 204])]);

        $manager->archiveListMember('list1', 'john.doe@example.org');
        $this->assertEquals('DELETE', $this->requests[0]['method']);
    }

    public function testGetLists(): void
    {
        $manager = $this->createInstance([$this->json(['lists' => [['id' => 'list1']]])]);

        $this->assertEquals([['id' => 'list1']], $manager->getLists(['count' => 100])['lists']);
        $this->assertEquals('https://us6.api.mailchimp.com/3.0/lists?count=100', $this->requests[0]['url']);
    }
}
