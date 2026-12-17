<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Grid;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Schema;
use Enhavo\Bundle\ResourceBundle\Collection\CollectionInterface;
use Enhavo\Bundle\ResourceBundle\Filter\Filter;
use Enhavo\Bundle\ResourceBundle\Grid\Grid;
use Enhavo\Bundle\ResourceBundle\RouteResolver\RouteResolverInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GridTest extends TestCase
{
    public function createDependencies()
    {
        $dependencies = new GridDependencies();
        $dependencies->routeResolver = $this->createMock(RouteResolverInterface::class);
        $dependencies->container = new Container();
        $dependencies->container->set(RouteResolverInterface::class, $dependencies->routeResolver);
        return $dependencies;
    }

    public function createInstance(GridDependencies $dependencies)
    {
        $instance = new Grid(
        );

        $instance->setContainer($dependencies->container);

        return $instance;
    }

    public function testNestedConfigureOptions()
    {
        $dependencies = $this->createDependencies();
        $instance = $this->createInstance($dependencies);

        $optionResolver = new OptionsResolver();
        $instance->configureOptions($optionResolver);
        $options = $optionResolver->resolve([
            'resource' => 'app.test'
        ]);

        $this->assertIsArray($options['routes']);
    }

    public function testDescribeFiltersAndCollection()
    {
        $filter = $this->createMock(Filter::class);
        $filter->method('createViewData')->willReturn(['label' => 'Title', 'component' => 'filter-text']);

        $collection = $this->createMock(CollectionInterface::class);
        $collection->expects($this->once())->method('describe')->willReturnCallback(function (Schema $schema) {
            $schema->object()->property('page', 'integer');
        });

        $grid = $this->getMockBuilder(Grid::class)->onlyMethods(['getFilters', 'getCollection'])->getMock();
        $grid->method('getFilters')->willReturn(['title' => $filter]);
        $grid->method('getCollection')->willReturn($collection);

        $documentation = new Documentation();
        $grid->describe($documentation->components()->schema('Context'));
        $schema = $documentation->getOutput()['components']['schemas']['Context'];

        $this->assertEquals('object', $schema['type']);
        $this->assertEquals(['description' => 'Title (filter-text)'], $schema['properties']['filters']['properties']['title']);
        $this->assertEquals(['type' => 'integer'], $schema['properties']['page'], 'The collection adds to the same object');
    }

    public function testDescribeWithoutFilters()
    {
        $grid = $this->getMockBuilder(Grid::class)->onlyMethods(['getFilters', 'getCollection'])->getMock();
        $grid->method('getFilters')->willReturn([]);
        $grid->method('getCollection')->willReturn($this->createMock(CollectionInterface::class));

        $documentation = new Documentation();
        $grid->describe($documentation->components()->schema('Context'));

        $this->assertArrayNotHasKey('properties', $documentation->getOutput()['components']['schemas']['Context']);
    }
}

class GridDependencies
{
    public ContainerInterface|MockObject $container;
    public RouteResolverInterface|MockObject $routeResolver;
}
