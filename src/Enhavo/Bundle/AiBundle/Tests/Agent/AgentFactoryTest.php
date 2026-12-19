<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tests\Agent;

use Enhavo\Bundle\AiBundle\Agent\AgentFactory;
use Enhavo\Bundle\AiBundle\Tests\Mock\ClockTool;
use Enhavo\Bundle\AiBundle\Tests\Tool\ToolFactoryTrait;
use Enhavo\Bundle\AiBundle\Tool\Type\SymfonyToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\Agent;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Toolbox\ToolboxInterface;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\ToolCallMessage;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Result\ToolCallResult;
use Symfony\AI\Platform\Test\InMemoryPlatform;
use Symfony\AI\Platform\Tool\ExecutionReference;
use Symfony\AI\Platform\Tool\Tool as SymfonyTool;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AgentFactoryTest extends TestCase
{
    use ToolFactoryTrait;

    private PlatformInterface $platform;
    private ToolboxInterface $symfonyToolbox;

    /** @var array<int, array{input: mixed, options: array}> requests the platform received */
    private array $requests = [];

    protected function setUp(): void
    {
        // calls the first offered tool once, then answers with the result of that tool
        $this->platform = new InMemoryPlatform(function ($model, $input, array $options) {
            $this->requests[] = ['input' => $input, 'options' => $options];

            $toolMessages = $input instanceof MessageBag ? array_values(array_filter($input->getMessages(), fn ($message) => $message instanceof ToolCallMessage)) : [];
            if ([] !== $toolMessages) {
                return (string) $toolMessages[0]->asText();
            }

            if (isset($options['tools'][0]) && $options['tools'][0] instanceof SymfonyTool && 'clock' === $options['tools'][0]->getName()) {
                return new ToolCallResult([new ToolCall('call_1', 'clock', [])]);
            }

            return 'done';
        });
        $this->symfonyToolbox = $this->createToolbox('clock', 'weather');
    }

    private function createInstance(array $agents = [], array $services = [], ?array $platforms = null): AgentFactory
    {
        $toolFactory = $this->createToolFactory();

        return new AgentFactory(
            $agents,
            new ServiceLocator(array_map(fn (object $service) => fn () => $service, $services)),
            new ServiceLocator(array_map(fn (object $service) => fn () => $service, $platforms ?? ['generic.default' => $this->platform])),
            new ToolManager(['greet' => ['type' => 'test']], $toolFactory, $this->createMock(AuthorizationCheckerInterface::class)),
            $toolFactory,
            $this->symfonyToolbox,
        );
    }

    private function createToolbox(string ...$names): ToolboxInterface
    {
        $toolbox = $this->createMock(ToolboxInterface::class);
        $toolbox->method('getTools')->willReturn(array_map(fn (string $name) => new SymfonyTool(new ExecutionReference(ClockTool::class), $name, $name), $names));

        return $toolbox;
    }

    private function createTool(string $name): Tool
    {
        return $this->createToolFactory()->create(['type' => SymfonyToolType::class, 'tool' => new SymfonyTool(new ExecutionReference(ClockTool::class), $name, $name)], $name);
    }

    /**
     * Calls the agent and returns the names of the tools it offered the platform in its first request
     *
     * @return string[]
     */
    private function getOfferedToolNames(AgentInterface $agent): array
    {
        $this->requests = [];
        $agent->call('Hi')->getContent();

        return array_map(fn (SymfonyTool $tool) => $tool->getName(), $this->requests[0]['options']['tools'] ?? []);
    }

    public function testCreatesConfiguredAgent()
    {
        $agent = $this->createInstance(['writer' => ['model' => 'gpt-config']])->create('writer');

        $this->assertInstanceOf(Agent::class, $agent);
        $this->assertEquals('gpt-config', $agent->getModel());
        $this->assertEquals('writer', $agent->getName());
    }

    public function testOptionsOverrideTheConfig()
    {
        $agent = $this->createInstance(['writer' => ['model' => 'gpt-config']])->create('writer', ['model' => 'gpt-option']);

        $this->assertEquals('gpt-option', $agent->getModel());
    }

    public function testCreatesAgentFromScratch()
    {
        $agent = $this->createInstance()->create(null, ['model' => 'gpt-test']);

        $this->assertEquals('gpt-test', $agent->getModel());
        $this->assertEquals('agent', $agent->getName());
    }

    public function testUnknownAgent()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('AI agent "unknown" does not exist');

        $this->createInstance(['writer' => ['model' => 'gpt']])->create('unknown');
    }

    public function testModelIsRequired()
    {
        $this->expectException(MissingOptionsException::class);

        $this->createInstance()->create();
    }

    public function testPlatformByIdOrInstance()
    {
        $other = $this->createMock(PlatformInterface::class);
        $factory = $this->createInstance(['writer' => ['model' => 'gpt', 'platform' => 'ai.platform.generic.other']], [], ['generic.default' => $this->platform, 'generic.other' => $other]);

        $this->assertInstanceOf(Agent::class, $factory->create('writer'));
        $this->assertInstanceOf(Agent::class, $factory->create(null, ['model' => 'gpt', 'platform' => 'generic.other']));
        $this->assertInstanceOf(Agent::class, $factory->create(null, ['model' => 'gpt', 'platform' => $other]));
    }

    public function testPlatformIsRequiredWithSeveralPlatforms()
    {
        $factory = $this->createInstance([], [], ['generic.a' => $this->platform, 'generic.b' => $this->platform]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('set the option "platform" to one of "generic.a", "generic.b"');
        $factory->create(null, ['model' => 'gpt']);
    }

    public function testUnknownPlatform()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Service "ai.platform.unknown" is not available');

        $this->createInstance()->create(null, ['model' => 'gpt', 'platform' => 'ai.platform.unknown']);
    }

    public function testNoToolsByDefault()
    {
        $this->assertEquals([], $this->getOfferedToolNames($this->createInstance()->create(null, ['model' => 'gpt'])));
    }

    public function testTools()
    {
        $agent = $this->createInstance()->create(null, ['model' => 'gpt', 'tools' => true]);

        $this->assertEquals(['greet'], $this->getOfferedToolNames($agent));
    }

    public function testToolsCustomReachToolManager()
    {
        // an unknown tool name throws, which shows the option is used
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tool "page_create" does not exist');

        $this->createInstance()->create(null, ['model' => 'gpt', 'tools' => true, 'tools_group' => 'admin', 'tools_custom' => ['page_create']]);
    }

    public function testSymfonyTools()
    {
        $factory = $this->createInstance();

        $this->assertEquals(['clock', 'weather'], $this->getOfferedToolNames($factory->create(null, ['model' => 'gpt', 'symfony_tools' => true])));
        $this->assertEquals(['weather'], $this->getOfferedToolNames($factory->create(null, ['model' => 'gpt', 'symfony_tools' => true, 'symfony_tools_custom' => ['weather']])));
    }

    public function testSymfonyToolIsExecuted()
    {
        $agent = $this->createInstance()->create(null, ['model' => 'gpt', 'symfony_tools' => true]);

        $this->assertEquals('{"result":"12:00"}', $agent->call('What time is it?')->getContent());
    }

    public function testUnknownSymfonyTool()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tool "page" does not exist. Available tools: "clock", "weather"');

        $this->createInstance()->create(null, ['model' => 'gpt', 'symfony_tools' => true, 'symfony_tools_custom' => ['page']]);
    }

    public function testSymfonyToolsNeedTheSymfonyToolbox()
    {
        $this->expectException(\LogicException::class);

        (new AgentFactory(platforms: new ServiceLocator(['generic.default' => fn () => $this->platform])))->create(null, ['model' => 'gpt', 'symfony_tools' => true]);
    }

    public function testToolsAdditional()
    {
        $agent = $this->createInstance(['writer' => ['model' => 'gpt']])->create('writer', ['tools_additional' => [$this->createTool('time'), $this->createTool('date')]]);

        $this->assertEquals(['time', 'date'], $this->getOfferedToolNames($agent));
    }

    public function testToolsAdditionalOnlyAcceptsEnhavoTools()
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createInstance()->create(null, ['model' => 'gpt', 'tools_additional' => [new SymfonyTool(new ExecutionReference(ClockTool::class), 'date', 'date')]]);
    }

    public function testAllToolsInOneToolboxInOrder()
    {
        $agent = $this->createInstance()->create(null, [
            'model' => 'gpt',
            'tools' => true,
            'tools_additional' => [$this->createTool('date')],
            'symfony_tools' => true,
        ]);

        $this->assertEquals(['greet', 'clock', 'weather', 'date'], $this->getOfferedToolNames($agent));
    }

    public function testToolNamesMustBeUnique()
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('two tools with the name "clock"');

        $this->createInstance()->create(null, [
            'model' => 'gpt',
            'symfony_tools' => true,
            'tools_additional' => [$this->createTool('clock')],
        ]);
    }

    public function testToolboxIgnoresTheOtherToolOptions()
    {
        $factory = $this->createInstance(['writer' => ['model' => 'gpt', 'toolbox' => 'app.toolbox', 'symfony_tools' => true]], ['app.toolbox' => $this->createToolbox('own')]);

        $this->assertEquals(['own'], $this->getOfferedToolNames($factory->create('writer', ['tools' => true, 'tools_additional' => [$this->createTool('date')]])));
        $this->assertEquals(['given'], $this->getOfferedToolNames($factory->create('writer', ['toolbox' => $this->createToolbox('given')])));
    }
}
