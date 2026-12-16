<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tool;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Component\Type\AbstractContainerType;
use Enhavo\Component\Type\TypeInterface;

/**
 * @property ToolTypeInterface            $type
 * @property ToolTypeInterface[]          $parents
 * @property ToolTypeExtensionInterface[] $extensions
 */
class Tool extends AbstractContainerType
{
    public function getName(): ?string
    {
        return $this->key;
    }

    public function getOptions(): array
    {
        return $this->options;
    }

    public function getType(): ToolTypeInterface
    {
        return $this->type;
    }

    public function getGroups(): string|array|bool|null
    {
        return $this->type->getGroups($this->options);
    }

    public function getPermission(): mixed
    {
        return $this->type->getPermission($this->options);
    }

    public function isEnabled(): bool
    {
        return $this->type->isEnabled($this->options);
    }

    /**
     * Executes parents, type and their extensions in order and returns the normalized data
     */
    public function execute(array $arguments): array
    {
        $data = new Data();
        $context = new Context();

        foreach ([...$this->parents, $this->type] as $type) {
            $type->execute($this->options, $arguments, $data, $context);
            if ($context->isStopped()) {
                break;
            }

            foreach ($this->getExtensionsFor($type) as $extension) {
                $extension->execute($this->options, $arguments, $data, $context);
                if ($context->isStopped()) {
                    break 2;
                }
            }
        }

        return $data->normalize();
    }

    public function getDefinition(): ToolDefinition
    {
        $definition = new ToolDefinition((string) $this->key);

        foreach ([...$this->parents, $this->type] as $type) {
            $type->describe($this->options, $definition);
            foreach ($this->getExtensionsFor($type) as $extension) {
                $extension->describe($this->options, $definition);
            }
        }

        return $definition;
    }

    /**
     * @return ToolTypeExtensionInterface[]
     */
    private function getExtensionsFor(TypeInterface $type): array
    {
        return array_filter($this->extensions, fn ($extension) => $this->isExtendable($type, $extension));
    }
}
