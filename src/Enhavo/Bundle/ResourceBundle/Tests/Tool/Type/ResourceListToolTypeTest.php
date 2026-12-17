<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Tool\Type;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Schema;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\Type\BaseToolType;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\Collection\ResourceItems;
use Enhavo\Bundle\ResourceBundle\Exception\CollectionException;
use Enhavo\Bundle\ResourceBundle\Exception\FilterException;
use Enhavo\Bundle\ResourceBundle\Grid\Grid;
use Enhavo\Bundle\ResourceBundle\Grid\GridFactory;
use Enhavo\Bundle\ResourceBundle\Tool\Type\ResourceListToolType;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ResourceListToolTypeTest extends TestCase
{
    private Grid|MockObject $grid;
    private GridFactory|MockObject $gridFactory;

    protected function setUp(): void
    {
        $this->grid = $this->createMock(Grid::class);
        $this->grid->method('getPermission')->willReturnCallback(fn (string $action) => new Permission('app.foo', $action));

        $this->gridFactory = $this->createMock(GridFactory::class);
        $this->gridFactory->method('create')->with('app.foo')->willReturn($this->grid);
    }

    private function createInstance(array $options = []): Tool
    {
        $type = new ResourceListToolType($this->gridFactory);
        $type->setParent($base = new BaseToolType());

        return new Tool($type, [$base], array_merge(['grid' => 'app.foo'], $options), 'foo_list');
    }

    private function givenItems(array $normalized, ?array $expectedContext = null): void
    {
        $items = $this->createMock(ResourceItems::class);
        $items->method('normalize')->willReturn($normalized);

        $method = $this->grid->expects($this->once())->method('getItems');
        if (null !== $expectedContext) {
            $method->with($expectedContext);
        }
        $method->willReturn($items);
    }

    public function testList()
    {
        $items = [
            [
                'data' => ['title' => 'Dogs', 'public' => true],
                'id' => 5,
                'url' => null,
                'children' => [
                    ['data' => ['title' => 'Puppies', 'public' => false], 'id' => 6, 'url' => '/dogs/puppies', 'children' => []],
                ],
            ],
        ];
        $this->givenItems(['items' => $items, 'meta' => ['filtered' => false]], ['data_format' => 'object']);

        $result = $this->createInstance()->execute([]);

        $this->assertEquals(['items' => $items, 'meta' => ['filtered' => false]], $result, 'The collection already returns the values keyed by column');
    }

    public function testArgumentsArePassedAsGridContext()
    {
        $this->givenItems(['items' => [], 'meta' => []], [
            'filters' => ['title' => 'Dog'],
            'sorting' => ['title' => 'desc'],
            'page' => 2,
            'limit' => 10,
            'data_format' => 'object',
        ]);

        $this->createInstance()->execute(['filters' => ['title' => 'Dog'], 'sorting' => ['title' => 'desc'], 'page' => 2, 'limit' => 10, 'data_format' => 'array']);
    }

    public function testInvalidContextFromCollection()
    {
        $this->grid->method('getItems')->willThrowException(CollectionException::invalidContext('page', 'a positive integer'));

        $this->assertEquals(['success' => false, 'error' => 'Context "page" must be a positive integer'], $this->createInstance()->execute(['page' => 0]));
    }

    public function testInvalidFilterValue()
    {
        $this->grid->method('getItems')->willThrowException(new FilterException('Value invalid, must be one of 1,2'));

        $this->assertEquals(['success' => false, 'error' => 'Value invalid, must be one of 1,2'], $this->createInstance()->execute(['filters' => ['public' => 'yes']]));
    }

    public function testDescribeFromGrid()
    {
        $this->grid->expects($this->once())->method('describe')->willReturnCallback(function (Schema $schema) {
            $object = $schema->object();
            $object->property('filters', 'object')->property('title', 'schema')->add(['description' => 'Title (filter-text)']);
            $object->property('page', 'integer');
        });

        $parameters = json_decode(json_encode($this->createInstance()->getDefinition()->getParameters()), true);

        $this->assertArrayNotHasKey('required', $parameters, 'All parameters are optional');
        $this->assertEquals(['filters', 'page'], array_keys($parameters['properties']));
        $this->assertEquals(['description' => 'Title (filter-text)'], $parameters['properties']['filters']['properties']['title']);
        $this->assertEquals(['type' => 'integer'], $parameters['properties']['page']);
    }

    public function testDescribeWithoutContext()
    {
        $this->grid->method('describe')->willReturnCallback(fn (Schema $schema) => $schema->object());

        $this->assertEquals([], (array) $this->createInstance()->getDefinition()->getParameters()['properties']);
    }

    public function testPermission()
    {
        $this->assertEquals(new Permission('app.foo', Permission::INDEX), $this->createInstance()->getPermission());
        $this->assertEquals('ROLE_AI', $this->createInstance(['permission' => 'ROLE_AI'])->getPermission());
    }
}
