<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailjet\Tests;

use Enhavo\Component\Mailjet\ApiManager;
use Enhavo\Component\Mailjet\Exception\RequestException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class ApiManagerTest extends TestCase
{
    private array $requests = [];

    private function createInstance(array $responses): ApiManager
    {
        $this->requests = [];
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$responses) {
            $this->requests[] = ['method' => $method, 'url' => $url, 'options' => $options];

            return array_shift($responses);
        });

        return new ApiManager('key', 'secret', $client);
    }

    private function json(array $data, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($data), ['http_code' => $status, 'response_headers' => ['content-type' => 'application/json']]);
    }

    public function testCreateContact(): void
    {
        $manager = $this->createInstance([$this->json(['Count' => 1, 'Data' => [['ID' => 42, 'Email' => 'john.doe@example.org']], 'Total' => 1], 201)]);

        $contact = $manager->createContact('john.doe@example.org', ['Name' => 'John']);

        $this->assertEquals(42, $contact['ID']);
        $this->assertEquals('POST', $this->requests[0]['method']);
        $this->assertEquals('https://api.mailjet.com/v3/REST/contact', $this->requests[0]['url']);
        $this->assertEquals(['Name' => 'John', 'Email' => 'john.doe@example.org'], json_decode($this->requests[0]['options']['body'], true));
        $this->assertContains('Authorization: Basic '.base64_encode('key:secret'), $this->requests[0]['options']['headers']);
    }

    public function testGetContact(): void
    {
        $manager = $this->createInstance([$this->json(['Count' => 1, 'Data' => [['ID' => 42, 'Email' => 'john.doe@example.org']], 'Total' => 1])]);

        $contact = $manager->getContact('john.doe@example.org');

        $this->assertEquals(42, $contact['ID']);
        $this->assertEquals('https://api.mailjet.com/v3/REST/contact/john.doe%40example.org', $this->requests[0]['url']);
    }

    public function testGetContactNotFound(): void
    {
        $manager = $this->createInstance([$this->json(['ErrorInfo' => '', 'ErrorMessage' => 'Object not found', 'StatusCode' => 404], 404)]);

        $this->assertNull($manager->getContact(42));
    }

    public function testAddContactToList(): void
    {
        $manager = $this->createInstance([$this->json(['Count' => 1, 'Data' => [['ContactsLists' => [['ListID' => 7, 'Action' => 'addnoforce']]]], 'Total' => 1], 201)]);

        $manager->addContactToList(42, 7);

        $this->assertEquals('https://api.mailjet.com/v3/REST/contact/42/managecontactslists', $this->requests[0]['url']);
        $this->assertEquals(['ContactsLists' => [['Action' => 'addnoforce', 'ListID' => 7]]], json_decode($this->requests[0]['options']['body'], true));
    }

    public function testRemoveContactFromList(): void
    {
        $manager = $this->createInstance([$this->json(['Count' => 1, 'Data' => [], 'Total' => 1], 201)]);

        $manager->removeContactFromList(42, 7);

        $this->assertEquals(['ContactsLists' => [['Action' => 'remove', 'ListID' => 7]]], json_decode($this->requests[0]['options']['body'], true));
    }

    public function testGetContactLists(): void
    {
        $manager = $this->createInstance([$this->json(['Count' => 1, 'Data' => [['ListID' => 7, 'IsUnsub' => false]], 'Total' => 1])]);

        $this->assertEquals([['ListID' => 7, 'IsUnsub' => false]], $manager->getContactLists(42));
        $this->assertEquals('https://api.mailjet.com/v3/REST/contact/42/getcontactslists', $this->requests[0]['url']);
    }

    public function testDeleteContact(): void
    {
        $manager = $this->createInstance([new MockResponse('', ['http_code' => 200])]);

        $manager->deleteContact(42);

        $this->assertEquals('DELETE', $this->requests[0]['method']);
        $this->assertEquals('https://api.mailjet.com/v4/contacts/42', $this->requests[0]['url']);
    }

    public function testRequestError(): void
    {
        $manager = $this->createInstance([$this->json(['ErrorInfo' => '', 'ErrorMessage' => 'MJ18 A Contact resource with value "john.doe@example.org" for Email already exists.', 'StatusCode' => 400], 400)]);

        try {
            $manager->createContact('john.doe@example.org');
            $this->fail('Expected exception');
        } catch (RequestException $exception) {
            $this->assertEquals(400, $exception->getCode());
            $this->assertStringContainsString('already exists', $exception->getMessage());
            $this->assertEquals(400, $exception->response['StatusCode']);
        }
    }

    public function testGetLists(): void
    {
        $manager = $this->createInstance([$this->json(['Count' => 1, 'Data' => [['ID' => 7, 'Name' => 'Newsletter']], 'Total' => 1])]);

        $this->assertEquals([['ID' => 7, 'Name' => 'Newsletter']], $manager->getLists(['Limit' => 100]));
        $this->assertEquals('https://api.mailjet.com/v3/REST/contactslist?Limit=100', $this->requests[0]['url']);
    }
}
