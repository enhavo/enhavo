<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tests\Tool\Type;

use Enhavo\Bundle\AiBundle\Tests\Mock\ClockTool;
use Enhavo\Bundle\AiBundle\Tests\Tool\ToolFactoryTrait;
use Enhavo\Bundle\AiBundle\Tool\Type\SymfonyToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\Toolbox\Exception\ToolNotFoundException;
use Symfony\AI\Platform\Tool\ExecutionReference;
use Symfony\AI\Platform\Tool\Tool as SymfonyTool;
use Symfony\Component\DependencyInjection\ServiceLocator;

class SymfonyToolTypeTest extends TestCase
{
    use ToolFactoryTrait;

    private function createTool(SymfonyTool $tool, array $options = [], ?SymfonyToolType $type = null): Tool
    {
        return $this->createToolFactory($type ?? new SymfonyToolType())
            ->create(['type' => 'symfony', 'tool' => $tool] + $options, $tool->getName());
    }

    private function createAddTool(): SymfonyTool
    {
        return new SymfonyTool(new ExecutionReference(ClockTool::class, 'add'), 'add', 'Adds two numbers', [
            'type' => 'object',
            'properties' => ['a' => ['type' => 'integer'], 'b' => ['type' => 'integer']],
            'required' => ['a', 'b'],
            '$defs' => ['number' => ['type' => 'integer']],
        ]);
    }

    public function testDescribe()
    {
        $definition = $this->createTool($this->createAddTool())->getDefinition();

        $this->assertEquals('add', $definition->name);
        $this->assertEquals('Adds two numbers', $definition->description);
        $this->assertEquals(['a' => ['type' => 'integer'], 'b' => ['type' => 'integer']], $definition->properties);
        $this->assertEquals(['a', 'b'], $definition->required);
        $this->assertEquals(['number' => ['type' => 'integer']], $definition->definitions);
    }

    public function testDescribeWithoutParameters()
    {
        $definition = $this->createTool(new SymfonyTool(new ExecutionReference(ClockTool::class), 'clock', 'Clock'), ['description' => 'Own description'])->getDefinition();

        $this->assertEquals('Own description', $definition->description, 'The description option wins');
        $this->assertEquals([], $definition->properties);
        $this->assertEquals(['type' => 'object', 'properties' => (object) []], $definition->getParameters());
    }

    public function testExecuteArrayResult()
    {
        $tool = $this->createTool(new SymfonyTool(new ExecutionReference(ClockTool::class, 'times'), 'times', 'Times'));

        $this->assertEquals(['morning' => '08:00', 'evening' => '20:00'], $tool->execute([]));
    }

    public function testExecuteScalarResult()
    {
        $this->assertEquals(['result' => 5], $this->createTool($this->createAddTool())->execute(['a' => 2, 'b' => 3]));
    }

    public function testExecuteService()
    {
        $type = new SymfonyToolType(new ServiceLocator([ClockTool::class => fn () => new ClockTool('08:15')]));
        $tool = $this->createTool(new SymfonyTool(new ExecutionReference(ClockTool::class), 'clock', 'Clock'), [], $type);

        $this->assertEquals(['result' => '08:15'], $tool->execute([]));
    }

    public function testExecuteUnknownClass()
    {
        $tool = $this->createTool(new SymfonyTool(new ExecutionReference('App\\Missing'), 'missing', 'Missing'));

        $this->expectException(ToolNotFoundException::class);
        $tool->execute([]);
    }
}
