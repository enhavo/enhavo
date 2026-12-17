<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tests\Tool;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\FrameworkBundle\Tool\AbstractToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TestToolType extends AbstractToolType
{
    public bool $stop = false;
    public mixed $permission = null;
    public ?\Throwable $exception = null;
    public bool $lazySchema = false;
    /** Changes the definition after the default parameter was added */
    public ?\Closure $describe = null;

    public function getPermission($options): mixed
    {
        return $this->permission ?? parent::getPermission($options);
    }

    public function execute($options, array $arguments, Data $data, Context $context): void
    {
        if (null !== $this->exception) {
            throw $this->exception;
        }

        $data->set('message', $options['greeting'].' '.$arguments['name']);
        $data->set('order', ['type']);
        $context->set('name', $arguments['name']);

        if ($this->stop) {
            $context->stop();
        }
    }

    public function describe($options, ToolDefinition $definition): void
    {
        $definition->addParameter('name', ['type' => 'string']);
        $definition->lazySchema = $this->lazySchema;

        if (null !== $this->describe) {
            ($this->describe)($definition);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['greeting' => 'Hello']);
    }

    public static function getName(): ?string
    {
        return 'test';
    }
}
