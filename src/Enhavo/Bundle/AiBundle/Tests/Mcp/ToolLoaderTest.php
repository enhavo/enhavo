<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tests\Mcp;

use Enhavo\Bundle\AiBundle\Mcp\ToolLoader;
use Enhavo\Bundle\FrameworkBundle\Tests\Tool\TestToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Component\Type\Factory;
use Enhavo\Component\Type\Registry;
use Mcp\Server;
use Mcp\Server\Transport\InMemoryTransport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Runs a real MCP server with the ToolLoader: initialize, tools/list and tools/call
 */
class ToolLoaderTest extends TestCase
{
    private function createToolManager(array $config, array $grantedPermissions = [], bool $lazySchema = false, ?\Throwable $exception = null): ToolManager
    {
        $type = new TestToolType();
        $type->lazySchema = $lazySchema;
        $type->exception = $exception;

        $container = new Container();
        $container->set(BaseToolType::class, new BaseToolType());
        $container->set(TestToolType::class, $type);

        $registry = new Registry('Tool');
        $registry->setContainer($container);
        $registry->register(BaseToolType::class, BaseToolType::class);
        $registry->register(TestToolType::class, TestToolType::class);

        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturnCallback(fn ($permission) => in_array($permission, $grantedPermissions, true));

        return new ToolManager($config, new Factory(Tool::class, $registry), $authorizationChecker);
    }

    /**
     * @param array[] $requests JSON-RPC requests after the initialize handshake
     *
     * @return array<int, array> responses indexed by request id
     */
    private function runServer(ToolLoader $loader, array $requests): array
    {
        $messages = [
            json_encode(['jsonrpc' => '2.0', 'id' => 0, 'method' => 'initialize', 'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => new \stdClass(),
                'clientInfo' => ['name' => 'test', 'version' => '1.0'],
            ]]),
            json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']),
        ];
        foreach ($requests as $request) {
            $messages[] = json_encode(['jsonrpc' => '2.0'] + $request);
        }

        $transport = new RecordingTransport($messages);
        Server::builder()
            ->setServerInfo('enhavo', '1.0')
            ->addLoaders([$loader])
            ->build()
            ->run($transport);

        $responses = [];
        foreach ($transport->sent as $data) {
            $message = json_decode($data, true);
            if (isset($message['id'])) {
                $responses[$message['id']] = $message;
            }
        }

        return $responses;
    }

    public function testListAndCall()
    {
        $loader = new ToolLoader($this->createToolManager([
            'greet' => ['type' => 'test', 'description' => 'Greets someone'],
        ]));

        $responses = $this->runServer($loader, [
            ['id' => 1, 'method' => 'tools/list'],
            ['id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'greet', 'arguments' => ['name' => 'Peter']]],
        ]);

        $tools = $responses[1]['result']['tools'];
        $this->assertCount(1, $tools);
        $this->assertEquals('greet', $tools[0]['name']);
        $this->assertEquals('Greets someone', $tools[0]['description']);
        $this->assertEquals(['name'], $tools[0]['inputSchema']['required']);

        $result = $responses[2]['result'];
        $this->assertFalse($result['isError'] ?? false);
        $this->assertStringContainsString('Hello Peter', $result['content'][0]['text']);
    }

    public function testPermissionsOfTheUser()
    {
        $loader = new ToolLoader($this->createToolManager([
            'greet' => ['type' => 'test'],
            'admin' => ['type' => 'test', 'permission' => 'ROLE_ADMIN'],
        ]));

        $responses = $this->runServer($loader, [['id' => 1, 'method' => 'tools/list']]);

        $this->assertEquals(['greet'], array_column($responses[1]['result']['tools'], 'name'));
    }

    public function testGroupsAndAllowedTools()
    {
        $toolManager = $this->createToolManager([
            'greet' => ['type' => 'test', 'groups' => ['chat']],
            'welcome' => ['type' => 'test', 'groups' => ['mcp']],
            'other' => ['type' => 'test', 'groups' => ['mcp']],
        ]);

        $responses = $this->runServer(new ToolLoader($toolManager, 'mcp', ['welcome', 'greet']), [['id' => 1, 'method' => 'tools/list']]);

        $this->assertEquals(['welcome'], array_column($responses[1]['result']['tools'], 'name'));
    }

    public function testLazySchema()
    {
        $loader = new ToolLoader($this->createToolManager(['greet' => ['type' => 'test']], [], true));

        $responses = $this->runServer($loader, [
            ['id' => 1, 'method' => 'tools/list'],
            ['id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'tool_schema', 'arguments' => ['name' => 'greet']]],
        ]);

        $this->assertEquals(['greet', 'tool_schema'], array_column($responses[1]['result']['tools'], 'name'));
        $schema = json_decode($responses[2]['result']['content'][0]['text'], true);
        $this->assertEquals(['name'], $schema['required']);
    }

    public function testArgumentsAreValidatedAgainstTheSchema()
    {
        $loader = new ToolLoader($this->createToolManager(['greet' => ['type' => 'test']]));

        $responses = $this->runServer($loader, [
            ['id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'greet', 'arguments' => []]],
        ]);

        $this->assertEquals(-32602, $responses[1]['error']['code']);
        $this->assertStringContainsString('Missing required properties: `name`', $responses[1]['error']['message']);
    }

    public function testFailingToolIsReportedAsResult()
    {
        $loader = new ToolLoader($this->createToolManager(['greet' => ['type' => 'test']], [], false, new \RuntimeException('Database down')));

        $responses = $this->runServer($loader, [
            ['id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'greet', 'arguments' => ['name' => 'Peter']]],
        ]);

        $text = $responses[1]['result']['content'][0]['text'];
        $this->assertStringContainsString('An error occurred while executing tool "greet"', $text);
        $this->assertStringNotContainsString('Database down', $text, 'Internal details are not sent to the client');
    }
}

class RecordingTransport extends InMemoryTransport
{
    /** @var string[] */
    public array $sent = [];

    public function send(string $data, array $context): void
    {
        $this->sent[] = $data;
        parent::send($data, $context);
    }
}
