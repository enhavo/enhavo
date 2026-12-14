<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\BlockBundle\Normalizer;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Normalizer\AbstractDataNormalizer;
use Enhavo\Bundle\BlockBundle\Block\BlockManager;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Enhavo\Bundle\FrameworkBundle\Template\TemplateResolver;

class NodeDataNormalizer extends AbstractDataNormalizer
{
    public function __construct(
        private readonly BlockManager $blockManager,
        private readonly TemplateResolver $templateResolver,
    ) {
    }

    public function buildData(Data $data, $object, ?string $format = null, array $context = [])
    {
        if (!$this->hasSerializationGroup(['endpoint', 'endpoint.block'], $context)) {
            return;
        }

        /* @var NodeInterface $object */
        $data->set('template', $this->getTemplate($object));
        $data->set('component', $this->getComponent($object));

        $children = [];
        foreach ($object->getChildren() as $child) {
            if (NodeInterface::TYPE_BLOCK === $child->type) {
                $children[] = $this->normalizer->normalize($child, null, ['groups' => 'endpoint']);
            }
        }
        $data->set('children', $children);

        $nodeData = [];
        if (NodeInterface::TYPE_BLOCK === $object->type) {
            if (empty($object->viewData)) {
                $this->blockManager->createViewData($object, $object->getBlock() ? $this->blockManager->findRootResource($object->getBlock()) : null);
            }

            if ($object->viewData) {
                foreach ($object->viewData as $key => $viewData) {
                    $nodeData[$key] = $this->normalizer->normalize($viewData, null, ['groups' => 'endpoint.block']);
                }
            }
        }
        $data->set('data', $nodeData);
    }

    public static function getSupportedTypes(): array
    {
        return [NodeInterface::class];
    }

    public function getSerializationGroups(array $groups, array $context = []): ?array
    {
        if (!$this->hasSerializationGroup(['endpoint', 'endpoint.block'], $context)) {
            return $groups;
        }

        return ['endpoint.block'];
    }

    private function getTemplate(NodeInterface $node): ?string
    {
        if (NodeInterface::TYPE_BLOCK === $node->type && $node->name) {
            $block = $this->blockManager->getBlock($node->name);
            $template = $block->getTemplate();

            return $this->templateResolver->resolve($template);
        }

        return null;
    }

    private function getComponent(NodeInterface $node): ?string
    {
        if (NodeInterface::TYPE_BLOCK === $node->type && $node->name) {
            $block = $this->blockManager->getBlock($node->name);

            return $block->getComponent();
        }

        return null;
    }
}
