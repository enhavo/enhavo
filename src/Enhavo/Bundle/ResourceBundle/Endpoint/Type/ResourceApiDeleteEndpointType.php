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

class ResourceApiDeleteEndpointType extends AbstractEndpointType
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

        $this->resourceManager->delete($resource);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $this->configureResourceOptions($resolver);
    }

    public function describe($options, Path $path): void
    {
        $method = $this->describeMethod($path, $options, Method::DELETE, 'Delete resource');
        $this->describeIdParameter($method);
        $method->response('200')->description('Resource deleted');
        $this->describePermission($method, $options);
    }

    public static function getName(): ?string
    {
        return 'resource_api_delete';
    }
}
