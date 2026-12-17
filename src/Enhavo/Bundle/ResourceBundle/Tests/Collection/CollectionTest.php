<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Collection;

use Doctrine\ORM\EntityManagerInterface;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\ResourceBundle\Collection\AbstractCollection;
use Enhavo\Bundle\ResourceBundle\Collection\ListCollection;
use Enhavo\Bundle\ResourceBundle\Collection\TableCollection;
use Enhavo\Bundle\ResourceBundle\Column\Column;
use Enhavo\Bundle\ResourceBundle\Exception\CollectionException;
use Enhavo\Bundle\ResourceBundle\ExpressionLanguage\ResourceExpressionLanguage;
use Enhavo\Bundle\ResourceBundle\Filter\FilterQueryFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManager;

class CollectionTest extends TestCase
{
    private function givenColumn(bool $sortable): Column
    {
        $column = $this->createMock(Column::class);
        $column->method('createColumnViewData')->willReturn(['sortable' => $sortable]);

        return $column;
    }

    public function testTableCollectionDescribesSortingAndPagination()
    {
        $collection = new TableCollection(
            $this->createMock(ResourceExpressionLanguage::class),
            $this->createMock(FilterQueryFactory::class),
            new RequestStack(),
            $this->createMock(RouterInterface::class),
        );
        $collection->setColumns(['title' => $this->givenColumn(true), 'image' => $this->givenColumn(false)]);

        $documentation = new Documentation();
        $collection->describe($documentation->components()->schema('Context'));
        $properties = $documentation->getOutput()['components']['schemas']['Context']['properties'];

        $this->assertEquals(['sorting', 'page', 'limit'], array_keys($properties));
        $this->assertEquals(['title'], array_keys($properties['sorting']['properties']), 'Only sortable columns');
        $this->assertEquals(['type' => 'string', 'enum' => ['asc', 'desc']], $properties['sorting']['properties']['title']);
        $this->assertEquals('integer', $properties['page']['type']);
        $this->assertEquals('integer', $properties['limit']['type']);
    }

    public function testItemDataFormat()
    {
        $collection = new TableCollection(
            $this->createMock(ResourceExpressionLanguage::class),
            $this->createMock(FilterQueryFactory::class),
            new RequestStack(),
            $this->createMock(RouterInterface::class),
        );
        $title = $this->createMock(Column::class);
        $title->method('createResourceViewData')->willReturn(['key' => 'title', 'value' => 'Dogs', 'component' => 'column-text']);
        $collection->setColumns(['title' => $title]);

        $createItemData = new \ReflectionMethod($collection, 'createItemData');

        $this->assertEquals([['key' => 'title', 'value' => 'Dogs', 'component' => 'column-text']], $createItemData->invoke($collection, new \stdClass(), []), 'View data for the admin list');
        $this->assertEquals([['key' => 'title', 'value' => 'Dogs', 'component' => 'column-text']], $createItemData->invoke($collection, new \stdClass(), ['data_format' => AbstractCollection::DATA_FORMAT_ARRAY]));
        $this->assertEquals(['title' => 'Dogs'], $createItemData->invoke($collection, new \stdClass(), ['data_format' => AbstractCollection::DATA_FORMAT_OBJECT]));

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Context "data_format" must be "array" or "object"');
        $createItemData->invoke($collection, new \stdClass(), ['data_format' => 'values']);
    }

    public function testContextValues()
    {
        $collection = new TableCollection(
            $this->createMock(ResourceExpressionLanguage::class),
            $this->createMock(FilterQueryFactory::class),
            new RequestStack(),
            $this->createMock(RouterInterface::class),
        );
        $getArray = new \ReflectionMethod($collection, 'getContextArray');
        $getInt = new \ReflectionMethod($collection, 'getContextPositiveInt');

        $this->assertEquals(['title' => 'Dog'], $getArray->invoke($collection, ['filters' => ['title' => 'Dog']], 'filters'));
        $this->assertEquals([], $getArray->invoke($collection, [], 'filters'));
        $this->assertSame(2, $getInt->invoke($collection, ['page' => 2], 'page', 1));
        $this->assertSame(2, $getInt->invoke($collection, ['page' => '2'], 'page', 1), 'A query parameter is a string');
        $this->assertSame(1, $getInt->invoke($collection, [], 'page', 1));
    }

    /**
     * @dataProvider invalidContextProvider
     */
    public function testInvalidContextValues(string $method, array $context, string $key, string $message)
    {
        $collection = new TableCollection(
            $this->createMock(ResourceExpressionLanguage::class),
            $this->createMock(FilterQueryFactory::class),
            new RequestStack(),
            $this->createMock(RouterInterface::class),
        );

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage($message);

        (new \ReflectionMethod($collection, $method))->invoke($collection, $context, $key);
    }

    public static function invalidContextProvider(): array
    {
        return [
            ['getContextArray', ['filters' => 'Dog'], 'filters', 'Context "filters" must be an object'],
            ['getContextPositiveInt', ['page' => 0], 'page', 'Context "page" must be a positive integer'],
            ['getContextPositiveInt', ['limit' => 'ten'], 'limit', 'Context "limit" must be a positive integer'],
        ];
    }

    public function testListCollectionHasNoSortingOrPages()
    {
        $collection = new ListCollection(
            $this->createMock(ResourceExpressionLanguage::class),
            $this->createMock(FilterQueryFactory::class),
            new RequestStack(),
            $this->createMock(RouterInterface::class),
            $this->createMock(CsrfTokenManager::class),
            $this->createMock(EntityManagerInterface::class),
            $this->createMock(AuthorizationCheckerInterface::class),
        );
        $collection->setColumns(['title' => $this->givenColumn(true)]);

        $documentation = new Documentation();
        $collection->describe($documentation->components()->schema('Context'));

        $this->assertEquals(['type' => 'object'], $documentation->getOutput()['components']['schemas']['Context']);
    }
}
