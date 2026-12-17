<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tool\Type;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\FrameworkBundle\Tool\AbstractToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\Collection\AbstractCollection;
use Enhavo\Bundle\ResourceBundle\Exception\CollectionException;
use Enhavo\Bundle\ResourceBundle\Exception\FilterException;
use Enhavo\Bundle\ResourceBundle\Grid\Grid;
use Enhavo\Bundle\ResourceBundle\Grid\GridFactory;
use Enhavo\Bundle\ResourceBundle\Grid\GridInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Lists resources with the filters, sorting and columns of a grid config.
 */
class ResourceListToolType extends AbstractToolType
{
    public function __construct(
        private readonly GridFactory $gridFactory,
    ) {
    }

    public function execute($options, array $arguments, Data $data, Context $context): void
    {
        $grid = $this->gridFactory->create($options['grid']);

        try {
            // the collection validates the arguments and returns the column values keyed by column, not the view data for the admin list
            $items = $grid->getItems(array_merge($arguments, ['data_format' => AbstractCollection::DATA_FORMAT_OBJECT]))->normalize();
        } catch (FilterException|CollectionException $exception) {
            $this->setError($exception->getMessage(), $data, $context);

            return;
        }

        $data->set('items', $items['items']);
        $data->set('meta', $items['meta']);
    }

    public function describe($options, ToolDefinition $definition): void
    {
        $grid = $this->gridFactory->create($options['grid']);

        // the grid describes the context it accepts, each property becomes an optional parameter
        foreach ($this->describeContext($grid) as $name => $property) {
            $definition->addParameter($name, $property, false);
        }
    }

    /**
     * The properties of the context the grid accepts, keyed by context key
     */
    private function describeContext(GridInterface $grid): array
    {
        $documentation = new Documentation('#/$defs/');
        $grid->describe($documentation->components()->schema('__context'));

        // an empty schema is normalized to an object
        $schema = (array) $documentation->getOutput()['components']['schemas']['__context'];

        return (array) ($schema['properties'] ?? []);
    }

    public function getPermission($options): mixed
    {
        if (null !== $options['permission']) {
            return $options['permission'];
        }

        /** @var Grid $grid */
        $grid = $this->gridFactory->create($options['grid']);

        return $grid->getPermission(Permission::INDEX);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('grid');
        $resolver->setAllowedTypes('grid', 'string');
    }

    public static function getName(): ?string
    {
        return 'resource_list';
    }

    private function setError(string $error, Data $data, Context $context): void
    {
        $data->set('success', false);
        $data->set('error', $error);
        $context->stop();
    }
}
