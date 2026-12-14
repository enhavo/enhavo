<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\Mailchimp\Tests\Client;

use Enhavo\Component\Mailchimp\Client\MailchimpClient;
use Enhavo\Component\Mailchimp\Exception\ConfigurationException;
use Enhavo\Component\Mailchimp\Exception\RequestException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Panther\ProcessManager\WebServerManager;

class MailchimpClientTest extends TestCase
{
    private const ENDPOINT = 'http://127.0.0.1:1235/3.0';

    private static ?WebServerManager $server = null;

    public static function setUpBeforeClass(): void
    {
        if (null === self::$server) {
            self::$server = new WebServerManager(__DIR__.'/../fixtures/server', '127.0.0.1', 1235, 'index.php', '/ready');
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

    private function createInstance(string $apiKey = 'secret-us6'): MailchimpClient
    {
        return new MailchimpClient(HttpClient::create(), $apiKey, null, null, self::ENDPOINT);
    }

    public function testServerFromApiKey(): void
    {
        $client = new MailchimpClient(HttpClient::create(), 'abc-us21');
        $this->assertEquals('https://us21.api.mailchimp.com/3.0/', $client->getEndpoint());

        $client = new MailchimpClient(HttpClient::create(), 'abc', 'eu1');
        $this->assertEquals('https://eu1.api.mailchimp.com/3.0/', $client->getEndpoint());
    }

    public function testInvalidApiKey(): void
    {
        $this->expectException(ConfigurationException::class);
        new MailchimpClient(HttpClient::create(), 'abc');
    }

    public function testPing(): void
    {
        $this->assertEquals(['health_status' => 'Everything\'s Chimpy!'], $this->createInstance()->ping());
    }

    public function testUnauthorized(): void
    {
        try {
            $this->createInstance('wrong-us6')->ping();
            $this->fail('Expected exception');
        } catch (RequestException $exception) {
            $this->assertEquals(401, $exception->getCode());
            $this->assertEquals('Your API key may be invalid.', $exception->getMessage());
            $this->assertEquals('API Key Invalid', $exception->response['title']);
        }
    }

    public function testServerError(): void
    {
        $this->expectException(RequestException::class);
        $this->createInstance()->request('GET', 'server/error-500');
    }

    public function testGetLists(): void
    {
        $result = $this->createInstance()->getLists(['count' => 100]);

        $this->assertEquals([['id' => 'list1']], $result['lists']);
        $this->assertEquals(['count' => '100'], $result['query']);
    }

    public function testGetList(): void
    {
        $this->assertEquals('Newsletter', $this->createInstance()->getList('list1')['name']);
    }

    public function testAddListMember(): void
    {
        $result = $this->createInstance()->addListMember('list1', ['email_address' => 'john.doe@example.org', 'status' => 'pending']);

        $this->assertEquals(md5('john.doe@example.org'), $result['id']);
        $this->assertEquals('pending', $result['status']);
    }

    public function testSetListMember(): void
    {
        // email is normalized for the subscriber hash
        $result = $this->createInstance()->setListMember('list1', ' John.Doe@Example.org', [
            'email_address' => 'john.doe@example.org',
            'status_if_new' => 'subscribed',
        ]);

        $this->assertEquals('subscribed', $result['status']);
        $this->assertEquals('john.doe@example.org', $result['email_address']);
    }

    public function testUpdateListMember(): void
    {
        $result = $this->createInstance()->updateListMember('list1', 'john.doe@example.org', ['merge_fields' => ['FNAME' => 'John']]);

        $this->assertEquals(['FNAME' => 'John'], $result['merge_fields']);
    }

    public function testGetListMember(): void
    {
        $client = $this->createInstance();

        $this->assertEquals('john.doe@example.org', $client->getListMember('list1', 'john.doe@example.org')['email_address']);
        $this->assertNull($client->getListMember('list1', 'unknown@example.org'));
    }

    public function testArchiveAndDeleteListMember(): void
    {
        $client = $this->createInstance();
        $client->archiveListMember('list1', 'john.doe@example.org');
        $client->deleteListMemberPermanent('list1', 'john.doe@example.org');

        $this->expectException(RequestException::class);
        $client->archiveListMember('list1', 'unknown@example.org');
    }
}
