<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Endpoint\Type;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Schema;
use Enhavo\Bundle\ResourceBundle\Endpoint\Type\ResourceListEndpointType;
use Enhavo\Bundle\ResourceBundle\Grid\Grid;
use Enhavo\Bundle\ResourceBundle\Grid\GridFactory;
use PHPUnit\Framework\TestCase;

class ResourceListEndpointTypeTest extends TestCase
{
    public function testDescribeRequestBodyFromGrid()
    {
        $grid = $this->createMock(Grid::class);
        $grid->method('getResourceName')->willReturn('app.foo');
        $grid->expects($this->once())->method('describe')->willReturnCallback(function (Schema $schema) {
            $schema->object()->property('page', 'integer');
        });
        $gridFactory = $this->createMock(GridFactory::class);
        $gridFactory->method('create')->with('app.foo')->willReturn($grid);

        $documentation = new Documentation();
        (new ResourceListEndpointType($gridFactory))->describe(['grid' => 'app.foo', 'permission' => 'index'], $documentation->path('/foo/list'));
        $output = $documentation->getOutput();
        $post = $output['paths']['/foo/list']['post'];

        $this->assertEquals(['app.foo'], $post['tags']);
        $this->assertEquals('#/components/schemas/app.foo.list', $post['requestBody']['content']['application/json']['schema']['$ref']);
        $this->assertEquals(['type' => 'object', 'properties' => ['page' => ['type' => 'integer']]], $output['components']['schemas']['app.foo.list']);
        $this->assertEquals(['items', 'meta'], array_keys($post['responses']['200']['content']['application/json']['schema']['properties']));
    }
}
