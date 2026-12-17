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
use Enhavo\Bundle\FrameworkBundle\Tool\AbstractToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\Form\FormDescriberInterface;
use Enhavo\Bundle\ResourceBundle\Form\FormNormalizerInterface;
use Enhavo\Bundle\ResourceBundle\Input\Input;
use Enhavo\Bundle\ResourceBundle\Input\InputFactory;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;
use Enhavo\Bundle\ResourceBundle\Tool\Trait\ResourceToolTypeTrait;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Creates a resource by submitting the arguments to the form of an input config.
 */
class ResourceCreateToolType extends AbstractToolType
{
    use ResourceToolTypeTrait;

    public function __construct(
        private readonly InputFactory $inputFactory,
        private readonly ResourceManager $resourceManager,
        private readonly FormNormalizerInterface $formErrorNormalizer,
        private readonly FormDescriberInterface $formDescriber,
    ) {
    }

    public function execute($options, array $arguments, Data $data, Context $context): void
    {
        /** @var Input $input */
        $input = $this->inputFactory->create($options['input']);

        if (!is_array($arguments['data'] ?? null)) {
            $this->setError('Argument "data" is missing or not an object', $data, $context);

            return;
        }

        $resource = $input->createResource();
        $this->submitForm($input, $resource, $arguments['data'], $data, $context);
    }

    public function describe($options, ToolDefinition $definition): void
    {
        $this->describeData($options, $definition, 'Form values of the new resource, keyed by form field');
    }

    public function getPermission($options): mixed
    {
        if (null !== $options['permission']) {
            return $options['permission'];
        }

        /** @var Input $input */
        $input = $this->inputFactory->create($options['input']);

        return $input->getPermission(Permission::CREATE);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->configureInputOption($resolver);
    }

    public static function getName(): ?string
    {
        return 'resource_create';
    }
}
