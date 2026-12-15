<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Endpoint\Type;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Method;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Path;
use Enhavo\Bundle\ApiBundle\Endpoint\AbstractEndpointType;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use Enhavo\Bundle\ResourceBundle\Endpoint\Trait\ResourceApiTrait;
use Enhavo\Bundle\ResourceBundle\Resource\ResourceManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactoryInterface;

class ResourceApiUpdateEndpointType extends AbstractEndpointType
{
    use ResourceApiTrait;

    public function __construct(
        private readonly ResourceManager $resourceManager,
        private readonly ClassMetadataFactoryInterface $classMetadataFactory,
    ) {
    }

    public function handleRequest($options, Request $request, Data $data, Context $context): void
    {
        $resource = $this->findResource($options, $request);
        $this->denyAccessUnlessPermitted($options, $resource);

        if (!$this->populateResource($resource, $options, $request, $data, $context)) {
            return;
        }

        $this->resourceManager->save($resource);

        $data['resource'] = $this->normalizeResource($resource, $options);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->configureResourceOptions($resolver, true);
    }

    public function describe($options, Path $path): void
    {
        $method = $this->describeMethod($path, $options, Method::POST, 'Update resource');
        $this->describeIdParameter($method);
        $this->describeRequestBody($method, $this->describeResourceSchema($path, $options, $options['populate_groups']));
        $this->describeResourceResponse($method, 'Resource updated', $this->describeResourceSchema($path, $options, $options['groups']));
        $this->describePermission($method, $options);
    }

    public static function getName(): ?string
    {
        return 'resource_api_update';
    }
}
