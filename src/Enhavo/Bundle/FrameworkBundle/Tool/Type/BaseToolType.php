<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tool\Type;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolTypeInterface;
use Enhavo\Component\Type\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BaseToolType extends AbstractType implements ToolTypeInterface
{
    public function execute($options, array $arguments, Data $data, Context $context): void
    {
    }

    public function describe($options, ToolDefinition $definition): void
    {
        $definition->description = $options['description'];
    }

    public function getGroups($options): string|array|bool|null
    {
        return $options['groups'];
    }

    public function getPermission($options): mixed
    {
        return $options['permission'];
    }

    public function isEnabled($options): bool
    {
        return $options['enabled'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'description' => null,
            'groups' => true,
            'permission' => null,
            'enabled' => true,
        ]);
        $resolver->setAllowedTypes('description', ['null', 'string']);
        $resolver->setAllowedTypes('groups', ['null', 'string', 'string[]', 'bool']);
        $resolver->setAllowedTypes('enabled', 'bool');
    }

    public static function getName(): ?string
    {
        return 'base';
    }
}
