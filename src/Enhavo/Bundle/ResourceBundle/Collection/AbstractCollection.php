<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Collection;

use Doctrine\ORM\EntityRepository;
use Enhavo\Bundle\ResourceBundle\Column\Column;
use Enhavo\Bundle\ResourceBundle\Exception\CollectionException;
use Enhavo\Bundle\ResourceBundle\Filter\Filter;

abstract class AbstractCollection implements CollectionInterface
{
    /**
     * Context "data_format": the item data as list with the view data of each column, e.g. [{"key": "title", "value": "Dogs"}]
     */
    public const DATA_FORMAT_ARRAY = 'array';

    /**
     * Context "data_format": the item data as object with the column values keyed by column, e.g. {"title": "Dogs"}
     */
    public const DATA_FORMAT_OBJECT = 'object';

    protected EntityRepository $repository;
    protected array $options;
    /** @var Filter[] */
    protected array $filters;
    /** @var Column[] */
    protected array $columns;
    protected array $routes;
    protected string $resourceName;

    public function setRepository(EntityRepository $repository): void
    {
        $this->repository = $repository;
    }

    public function setFilters(array $filters): void
    {
        $this->filters = $filters;
    }

    public function setColumns(array $columns): void
    {
        $this->columns = $columns;
    }

    public function setOptions(array $options): void
    {
        $this->options = $options;
    }

    public function setRoutes(array $routes): void
    {
        $this->routes = $routes;
    }

    public function setResourceName(string $resourceName): void
    {
        $this->resourceName = $resourceName;
    }

    /**
     * An object (key/value array) from the context, e.g. filters or sorting
     *
     * @throws CollectionException
     */
    protected function getContextArray(array $context, string $key): array
    {
        if (!isset($context[$key])) {
            return [];
        }

        if (!is_array($context[$key])) {
            throw CollectionException::invalidContext($key, 'an object');
        }

        return $context[$key];
    }

    /**
     * A positive integer from the context, e.g. page or limit, a numeric string of a query parameter is accepted
     *
     * @throws CollectionException
     */
    protected function getContextPositiveInt(array $context, string $key, mixed $default = null): mixed
    {
        if (!isset($context[$key])) {
            return $default;
        }

        $value = filter_var($context[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $value) {
            throw CollectionException::invalidContext($key, 'a positive integer');
        }

        return $value;
    }

    /**
     * The column data of an item in the context "data_format", self::DATA_FORMAT_ARRAY or self::DATA_FORMAT_OBJECT
     *
     * @throws CollectionException
     */
    protected function createItemData(object $resource, array $context): array
    {
        $format = $context['data_format'] ?? self::DATA_FORMAT_ARRAY;
        if (!in_array($format, [self::DATA_FORMAT_ARRAY, self::DATA_FORMAT_OBJECT], true)) {
            throw CollectionException::invalidContext('data_format', sprintf('"%s" or "%s"', self::DATA_FORMAT_ARRAY, self::DATA_FORMAT_OBJECT));
        }
        $values = self::DATA_FORMAT_OBJECT === $format;

        $data = [];
        foreach ($this->columns as $column) {
            $viewData = $column->createResourceViewData($resource);
            if ($values) {
                $data[$viewData['key']] = $viewData['value'] ?? null;
            } else {
                $data[] = $viewData;
            }
        }

        return $data;
    }
}
