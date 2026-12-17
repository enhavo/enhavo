<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tool\Trait;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Documentation;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Enhavo\Bundle\ResourceBundle\Input\Input;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Shared form handling of the resource tool types.
 */
trait ResourceToolTypeTrait
{
    private function configureInputOption(OptionsResolver $resolver): void
    {
        $resolver->setRequired('input');
        $resolver->setAllowedTypes('input', 'string');
    }

    /**
     * Describes the "data" parameter with the form of the input, with the same FormDescriber as the API documentation.
     */
    private function describeData(array $options, ToolDefinition $definition, string $description): void
    {
        // the form schema may be big, the agent fetches it only when it uses the tool
        $definition->lazySchema = true;

        /** @var Input $input */
        $input = $this->inputFactory->create($options['input']);
        $form = $this->createForm($input, $input->createResource());

        if (null === $form) {
            $definition->addParameter('data', ['type' => 'object', 'description' => $description]);

            return;
        }

        $documentation = new Documentation('#/$defs/');
        $this->formDescriber->describe($form, $documentation->components()->schema('__data'));
        $schemas = $documentation->getOutput()['components']['schemas'];

        $schema = (array) $schemas['__data'];
        $schema['description'] = $description;
        unset($schemas['__data']);

        $definition->addParameter('data', $schema);
        foreach ($schemas as $name => $sharedSchema) {
            $definition->definitions[$name] = $sharedSchema;
        }
    }

    private function createForm(Input $input, object $resource): ?FormInterface
    {
        // no CSRF token: the tool is called by the agent inside an authenticated request, not by a browser form post
        return $input->createForm($resource, ['form_options' => ['csrf_protection' => false]]);
    }

    /**
     * Submits the data to the form of the input and saves the resource if the form is valid.
     * Fields missing in $values are not changed.
     */
    private function submitForm(Input $input, object $resource, array $values, Data $data, Context $context): void
    {
        $form = $this->createForm($input, $resource);
        if (null === $form) {
            throw new \LogicException(sprintf('The input of resource "%s" has no form configured.', $input->getResourceName()));
        }

        $form->submit($values, false);

        $context->set('form', $form);
        $context->set('resource', $resource);

        if (!$form->isValid()) {
            $data->set('success', false);
            $data->set('errors', $this->formErrorNormalizer->normalize($form));

            return;
        }

        $this->resourceManager->save($resource);

        $data->set('success', true);
        $data->set('id', $resource->getId());
        $data->set('resource', $input->getViewData($resource, ['fields' => ['resource']])['resource']);
    }

    private function setError(string $error, Data $data, Context $context): void
    {
        $data->set('success', false);
        $data->set('error', $error);
        $context->stop();
    }
}
