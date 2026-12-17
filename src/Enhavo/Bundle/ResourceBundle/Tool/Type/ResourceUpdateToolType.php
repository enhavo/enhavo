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
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Updates a resource by submitting the arguments to the form of an input config,
 * like the ResourceUpdateEndpointType does with a request. Only the given fields are changed.
 */
class ResourceUpdateToolType extends AbstractToolType
{
    use ResourceToolTypeTrait;

    public function __construct(
        private readonly InputFactory $inputFactory,
        private readonly ResourceManager $resourceManager,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly FormNormalizerInterface $formErrorNormalizer,
        private readonly FormDescriberInterface $formDescriber,
    ) {
    }

    public function execute($options, array $arguments, Data $data, Context $context): void
    {
        /** @var Input $input */
        $input = $this->inputFactory->create($options['input']);

        $id = $arguments['id'] ?? null;
        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            $this->setError('Argument "id" is missing or not an integer', $data, $context);

            return;
        }

        if (!is_array($arguments['data'] ?? null)) {
            $this->setError('Argument "data" is missing or not an object', $data, $context);

            return;
        }

        // the input's default repository arguments read the id from the request, which a tool call doesn't have
        $resource = $this->resourceManager->getRepository($input->getResourceName())->find((int) $id);
        if (null === $resource) {
            $this->setError(sprintf('Resource with id "%s" not found', $id), $data, $context);

            return;
        }

        // the ToolManager checked the permission without a subject, voters may decide differently for this resource
        if (!$this->authorizationChecker->isGranted($this->getPermission($options), $resource)) {
            $this->setError('Access denied', $data, $context);

            return;
        }

        $input->setResource($resource);
        $this->submitForm($input, $resource, $arguments['data'], $data, $context);
    }

    public function describe($options, ToolDefinition $definition): void
    {
        $definition->addParameter('id', [
            'type' => 'integer',
            'description' => 'Id of the resource to update',
        ]);
        $this->describeData($options, $definition, 'Form values to change, keyed by form field. Fields not given stay unchanged');
    }

    /**
     * The ToolManager only hands out the tool to users granted this permission. execute checks it again
     * with the resource as subject. A permission option in the tool config takes precedence.
     */
    public function getPermission($options): mixed
    {
        if (null !== $options['permission']) {
            return $options['permission'];
        }

        /** @var Input $input */
        $input = $this->inputFactory->create($options['input']);

        return $input->getPermission(Permission::UPDATE);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->configureInputOption($resolver);
    }

    public static function getName(): ?string
    {
        return 'resource_update';
    }
}
