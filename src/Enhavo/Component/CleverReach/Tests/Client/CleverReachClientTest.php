<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Component\CleverReach\Tests\Client;

use Enhavo\Component\CleverReach\Client\CleverReachClient;
use Enhavo\Component\CleverReach\Exception\AuthorizeException;
use Enhavo\Component\CleverReach\Exception\RequestException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Panther\ProcessManager\WebServerManager;

class CleverReachClientTest extends TestCase
{
    private const ENDPOINT = 'http://127.0.0.1:1234';

    private static ?WebServerManager $server = null;

    public static function setUpBeforeClass(): void
    {
        if (null === self::$server) {
            self::$server = new WebServerManager(__DIR__.'/../fixtures/server', '127.0.0.1', 1234, 'index.php', '/ready');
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

    private function createInstance(bool $authorize = true): CleverReachClient
    {
        $client = new CleverReachClient(HttpClient::create(), null, self::ENDPOINT);
        if ($authorize) {
            $client->authorize('cli3ntId', 'clientS3cr3t');
        }

        return $client;
    }

    public function testAuthorize(): void
    {
        $client = $this->createInstance(false);

        $this->assertTrue($client->authorize('cli3ntId', 'clientS3cr3t'));
        $this->assertEquals('s3cr3t_acc3ss_token', $client->getAccessToken());
    }

    public function testFailAuthorize(): void
    {
        $this->expectException(AuthorizeException::class);
        $this->createInstance(false)->authorize('something', 'wrong');
    }

    public function testRequest(): void
    {
        $data = $this->createInstance()->request('get', '/action/test');
        $this->assertEquals('test', $data['test']);
    }

    public function testServerError(): void
    {
        $this->expectException(RequestException::class);
        $this->createInstance()->request('GET', '/server/error-500');
    }

    public function testNotFound(): void
    {
        $data = $this->createInstance()->request('GET', '/server/error-404');
        $this->assertEquals(404, $data['error']['code']);
    }

    public function testUnauthorized(): void
    {
        $this->expectException(RequestException::class);
        $this->createInstance()->request('GET', '/server/error-403');
    }

    public function testCreateSubscriber(): void
    {
        $data = $this->createInstance()->createSubscriber('john.doe@example.org', 123, false, [
            'salutation' => 'Mr.',
            'firstname' => 'John',
            'lastname' => 'Doe',
        ], [], ['tag 1', 'tag 2']);

        $this->assertEquals(1, $data['id']);
        $this->assertEquals('john.doe@example.org', $data['email']);
        $this->assertEquals(0, $data['activated']);
        $this->assertEquals(['salutation' => 'Mr.', 'firstname' => 'John', 'lastname' => 'Doe'], $data['attributes']);
        $this->assertEquals(['tag 1', 'tag 2'], $data['tags']);
    }

    public function testGetSubscriber(): void
    {
        $client = $this->createInstance();

        $this->assertEquals(1, $client->getSubscriber('john.doe@example.org', 123)['id']);
        $this->assertEquals(404, $client->getSubscriber('unknown@example.org', 123)['error']['code']);
    }

    public function testSetSubscriberStatus(): void
    {
        $client = $this->createInstance();

        $this->assertTrue($client->setSubscriberStatus('john.doe@example.org', 123));
        $this->assertTrue($client->setSubscriberStatus('john.doe@example.org', 123, false));
    }

    public function testDeleteSubscriber(): void
    {
        $this->assertTrue($this->createInstance()->deleteSubscriber('john.doe@example.org', 123));
    }
}
