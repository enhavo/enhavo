<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tests\Command;

use Enhavo\Bundle\FrameworkBundle\Command\AiToolDescribeCommand;
use Enhavo\Bundle\FrameworkBundle\Tests\Tool\TestToolType;
use Enhavo\Bundle\FrameworkBundle\Tests\Tool\TestToolTypeExtension;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Component\Type\Factory;
use Enhavo\Component\Type\Registry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AiToolDescribeCommandTest extends TestCase
{
    private function createTester(array $config, bool $lazySchema = false): CommandTester
    {
        $type = new TestToolType();
        $type->lazySchema = $lazySchema;

        $container = new Container();
        $container->set(BaseToolType::class, new BaseToolType());
        $container->set(TestToolType::class, $type);
        $container->set(TestToolTypeExtension::class, new TestToolTypeExtension());

        $registry = new Registry('Tool');
        $registry->setContainer($container);
        $registry->register(BaseToolType::class, BaseToolType::class);
        $registry->register(TestToolType::class, TestToolType::class);
        $registry->registerExtension(TestToolTypeExtension::class, TestToolTypeExtension::class);

        $factory = new Factory(Tool::class, $registry);
        $toolManager = new ToolManager($config, $factory, $this->createMock(AuthorizationCheckerInterface::class));

        return new CommandTester(new AiToolDescribeCommand($config, $toolManager));
    }

    public function testDescribe()
    {
        $tester = $this->createTester([
            'greet' => ['type' => 'test', 'description' => 'Greets someone', 'permission' => 'ROLE_ADMIN', 'groups' => ['chat']],
        ]);

        $this->assertEquals(Command::SUCCESS, $tester->execute(['key' => 'greet']));
        $display = $tester->getDisplay();

        $this->assertStringContainsString('Tool "greet"', $display);
        $this->assertStringContainsString('Greets someone', $display);
        $this->assertStringContainsString('test ('.TestToolType::class.')', $display);
        $this->assertStringContainsString('ROLE_ADMIN', $display);
        $this->assertStringContainsString('["chat"]', $display);

        $this->assertStringNotContainsString('Type hierarchy', $display);
        $this->assertStringNotContainsString('Extensions', $display);
        $this->assertStringContainsString('"required": [', $display);
        $this->assertStringContainsString('"loud"', $display, 'Parameters added by the extension are shown');
        $this->assertMatchesRegularExpression('/Lazy schema\s+no/', $display);
        $this->assertStringNotContainsString('Lazy description', $display);
        $this->assertMatchesRegularExpression('/Parameters, sent with every request\s+\d+/', $display);
        $this->assertStringNotContainsString('Full schema, returned by', $display);
        $this->assertStringNotContainsString('Lazy parameters, sent with every request', $display);
    }

    public function testLazySchema()
    {
        $tester = $this->createTester(['greet' => ['type' => 'test']], true);

        $this->assertEquals(Command::SUCCESS, $tester->execute(['key' => 'greet']));
        $display = $tester->getDisplay();

        $this->assertMatchesRegularExpression('/Lazy schema\s+yes/', $display);
        $this->assertStringContainsString('call tool_schema with name "greet"', $display, 'The lazy description is shown');
        $this->assertMatchesRegularExpression('/\(\d+ chars\)/', $display);
        $this->assertMatchesRegularExpression('/Lazy parameters, sent with every request\s+\d+/', $display);
        $this->assertMatchesRegularExpression('/Full schema\s+\d+/', $display);
        $this->assertStringContainsString('Lazy parameters, sent with every request', $display);
        $this->assertStringContainsString('Full Parameters  (JSON schema)', $display);
    }

    public function testList()
    {
        $tester = $this->createTester([
            'greet' => ['type' => 'test', 'permission' => 'ROLE_ADMIN', 'groups' => ['chat']],
            'welcome' => ['type' => 'test', 'enabled' => false],
        ]);

        $this->assertEquals(Command::SUCCESS, $tester->execute([]));
        $display = $tester->getDisplay();

        $this->assertMatchesRegularExpression('/greet\s+\["chat"\]\s+ROLE_ADMIN\s+true/', $display);
        $this->assertMatchesRegularExpression('/welcome\s+.+\s+false/', $display);
        $this->assertStringNotContainsString('Parameters', $display);
    }

    public function testListWithoutTools()
    {
        $tester = $this->createTester([]);

        $this->assertEquals(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('(no tools configured)', $tester->getDisplay());
    }

    public function testUnknownTool()
    {
        $tester = $this->createTester(['greet' => ['type' => 'test'], 'welcome' => ['type' => 'test']]);

        $this->assertEquals(Command::FAILURE, $tester->execute(['key' => 'other']));
        $this->assertStringContainsString('Tool "other" does not exist', $tester->getDisplay());
        $this->assertStringContainsString('welcome', $tester->getDisplay());
    }
}
