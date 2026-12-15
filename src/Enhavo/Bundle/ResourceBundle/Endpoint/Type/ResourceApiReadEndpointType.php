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

class ResourceApiReadEndpointType extends AbstractEndpointType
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

        $data['resource'] = $this->normalizeResource($resource, $options);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->configureResourceOptions($resolver);
    }

    public function describe($options, Path $path): void
    {
        $method = $this->describeMethod($path, $options, Method::GET, 'Read resource');
        $this->describeIdParameter($method);
        $this->describeResourceResponse($method, 'Resource', $this->describeResourceSchema($path, $options, $options['groups']));
        $this->describePermission($method, $options);
    }

    public static function getName(): ?string
    {
        return 'resource_api_read';
    }
}
