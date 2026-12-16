<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\BlockBundle\Form\Type;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Schema;
use Enhavo\Bundle\BlockBundle\Block\BlockManager;
use Enhavo\Bundle\BlockBundle\Entity\Node;
use Enhavo\Bundle\BlockBundle\Model\CustomNameInterface;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Enhavo\Bundle\FormBundle\Form\Type\PolyCollectionType;
use Enhavo\Bundle\ResourceBundle\Form\FormDescriberInterface;
use Enhavo\Bundle\ResourceBundle\Form\FormTypeDescribeAwareInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BlockCollectionType extends AbstractType implements FormTypeDescribeAwareInterface
{
    public function __construct(
        private readonly BlockManager $blockManager,
        private readonly FormDescriberInterface $formDescriber,
        private readonly FormFactoryInterface $formFactory,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'block.label.blocks',
            'translation_domain' => 'EnhavoBlockBundle',
            'entry_types' => $this->getEntryTypes(),
            'entry_types_options' => $this->getEntryTypesOptions(),
            'entry_types_prototype_data' => $this->getEntryTypesPrototypeData(),
            'entry_type_name' => 'name',
            'entry_type_resolver' => function (NodeInterface $node) {
                return $node->name;
            },
            'allow_add' => true,
            'allow_delete' => true,
            'item_groups' => [],
            'items' => [],
            'uuid_property' => 'uuid',
            'prototype_storage' => 'enhavo_block',
            'row_component' => 'form-block-collection-row',
            'custom_name_property' => function (NodeInterface $node) {
                if ($node instanceof CustomNameInterface) {
                    return $node->getCustomName();
                }

                return null;
            },
        ]);

        $resolver->setNormalizer('entry_type_filter', function (Options $options, $value) {
            if (null !== $value) {
                return $value;
            }

            if (0 === count($options['item_groups']) && 0 === count($options['items'])) {
                return null;
            }

            $keys = [];
            if (count($options['item_groups']) > 0) {
                foreach ($this->blockManager->getBlocks() as $key => $block) {
                    foreach ($block->getGroups() as $group) {
                        if (in_array($group, $options['item_groups'])) {
                            $keys[] = $key;
                            break;
                        }
                    }
                }
            }

            if (count($options['items']) > 0) {
                foreach ($this->blockManager->getBlocks() as $key => $block) {
                    if (in_array($key, $options['items'])) {
                        $keys[] = $key;
                    }
                }
            }

            return function () use ($keys) {
                return $keys;
            };
        });
    }

    private function getEntryTypes(): array
    {
        $types = [];
        foreach ($this->blockManager->getBlocks() as $key => $block) {
            $types[$key] = NodeType::class;
        }

        return $types;
    }

    private function getEntryTypesOptions(): array
    {
        $types = [];
        foreach ($this->blockManager->getBlocks() as $key => $block) {
            $types[$key] = [
                'block_type' => $block->getForm(),
                'label' => $block->getLabel(),
            ];
        }

        return $types;
    }

    private function getEntryTypesPrototypeData(): array
    {
        $data = [];
        foreach ($this->blockManager->getBlocks() as $key => $block) {
            $node = new Node();
            $node->name = $key;
            $block = $this->blockManager->getFactory($key)->createNew();
            $node->setBlock($block);
            $data[$key] = $node;
        }

        return $data;
    }

    public function getParent(): ?string
    {
        return PolyCollectionType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'enhavo_block_blocks';
    }

    public function describe($options, FormTypeInterface $form, Schema $schema)
    {
        $entryTypeOptions = $options['entry_types_options'];

        $allowedKeys = null;
        if (null !== $options['entry_type_filter']) {
            $allowedKeys = call_user_func($options['entry_type_filter'], array_keys($entryTypeOptions), $this);
        }

        $typeNames = [];
        foreach ($entryTypeOptions as $key => $entryTypeOption) {
            if ($allowedKeys !== null && !in_array($key, $allowedKeys)) {
                continue;
            }
            $entryType = $entryTypeOption['block_type'];
            $schemaName = str_replace('\\', '', $entryType);
            $typeNames[$key] = $schema->getDocumentation()->components()->ref($schemaName);
            if ($schema->getDocumentation()->components()->hasSchema($schemaName)) {
                continue;
            }
            $entryForm = $this->formFactory->create($entryType, null, []);
            $formSchema = $schema->getDocumentation()->components()->schema($schemaName);
            $this->formDescriber->describe($entryForm, $formSchema);
        }

        $object = $schema->array()->items()->object();

        $object
            ->property('position', 'number')->end()
            ->property('uuid', 'string')->end()
            ->property('name', 'string')
                ->enum(array_keys($typeNames))
                ->description('Key of the block type, it decides the schema of "block"')
            ->end()
            ->property('block', 'object')
                ->description('Data of the block, its schema depends on "name"')
            ->end()
        ;

        // one variant per block type: the name decides which schema the block has
        foreach ($typeNames as $key => $typeName) {
            $object->oneOf()->object()
                ->property('name', 'string')->const((string) $key)->end()
                ->property('block', 'schema')->ref($typeName)->end()
            ;
        }
    }
}
