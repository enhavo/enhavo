<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailjet\Tests\Client;

use Enhavo\Component\Mailjet\Client\MailjetClient;
use Enhavo\Component\Mailjet\Exception\RequestException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Panther\ProcessManager\WebServerManager;

class MailjetClientTest extends TestCase
{
    private const ENDPOINT = 'http://127.0.0.1:1236';

    private static ?WebServerManager $server = null;

    public static function setUpBeforeClass(): void
    {
        if (null === self::$server) {
            self::$server = new WebServerManager(__DIR__.'/../fixtures/server', '127.0.0.1', 1236, 'index.php', '/ready');
            self::$server->start();
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server instanceof WebServerManager) {
            self::$server->quit();
            self::$server = null;
        }
    }

    private function createInstance(string $apiKey = 'key', string $apiSecret = 'secret'): MailjetClient
    {
        return new MailjetClient(HttpClient::create(), $apiKey, $apiSecret, null, self::ENDPOINT);
    }

    public function testDefaultEndpoint(): void
    {
        $client = new MailjetClient(HttpClient::create(), 'key', 'secret');
        $this->assertEquals('https://api.mailjet.com/', $client->getEndpoint());
    }

    public function testCreateContact(): void
    {
        $contact = $this->createInstance()->createContact('john.doe@example.org', ['Name' => 'John']);

        $this->assertEquals(42, $contact['ID']);
        $this->assertEquals('john.doe@example.org', $contact['Email']);
        $this->assertEquals('John', $contact['Name']);
    }

    public function testCreateExistingContact(): void
    {
        try {
            $this->createInstance()->createContact('exists@example.org');
            $this->fail('Expected exception');
        } catch (RequestException $exception) {
            $this->assertEquals(400, $exception->getCode());
            $this->assertStringContainsString('already exists', $exception->getMessage());
            $this->assertEquals(400, $exception->response['StatusCode']);
        }
    }

    public function testGetContact(): void
    {
        $client = $this->createInstance();

        $this->assertEquals(42, $client->getContact('john.doe@example.org')['ID']);
        $this->assertEquals('john.doe@example.org', $client->getContact(42)['Email']);
        $this->assertNull($client->getContact('unknown@example.org'));
    }

    public function testUnauthorized(): void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionCode(401);
        $this->createInstance('key', 'wrong')->getContact(42);
    }

    public function testServerError(): void
    {
        $this->expectException(RequestException::class);
        $this->createInstance()->request('GET', 'server/error-500');
    }

    public function testAddContactToList(): void
    {
        $result = $this->createInstance()->addContactToList(42, 7);

        $this->assertEquals([['ContactsLists' => [['Action' => 'addnoforce', 'ListID' => 7]]]], $result);
    }

    public function testRemoveContactFromList(): void
    {
        $result = $this->createInstance()->removeContactFromList(42, 7);

        $this->assertEquals([['ContactsLists' => [['Action' => 'remove', 'ListID' => 7]]]], $result);
    }

    public function testGetContactLists(): void
    {
        $this->assertEquals([['ListID' => 7, 'IsUnsub' => false]], $this->createInstance()->getContactLists(42));
    }

    public function testGetLists(): void
    {
        $result = $this->createInstance()->request('GET', 'v3/REST/contactslist', [], ['Limit' => 100]);

        $this->assertEquals(['Limit' => '100'], $result['Query']);
        $this->assertEquals([['ID' => 7, 'Name' => 'Newsletter']], $this->createInstance()->getLists());
    }

    public function testDeleteContact(): void
    {
        $client = $this->createInstance();
        $client->deleteContact(42);

        $this->expectException(RequestException::class);
        $client->deleteContact(99);
    }
}
