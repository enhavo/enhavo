<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MultiTenancyBundle\Column\Type;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\MultiTenancyBundle\Model\TenantAwareInterface;
use Enhavo\Bundle\MultiTenancyBundle\Tenant\TenantManager;
use Enhavo\Bundle\ResourceBundle\Column\AbstractColumnType;
use Enhavo\Bundle\RoutingBundle\Column\Type\UrlColumnType;
use Enhavo\Bundle\RoutingBundle\Router\Router;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class TenantAwareUrlColumnType extends AbstractColumnType
{
    public function __construct(
        private readonly Router $router,
        private readonly RequestStack $requestStack,
        private readonly TenantManager $tenantManager,
    ) {
    }

    public function createResourceViewData(array $options, object $resource, Data $data): void
    {
        $url = $this->router->generate($resource, [], UrlGeneratorInterface::ABSOLUTE_PATH, $options['resolver_type']);
        $request = $this->requestStack->getMainRequest();

        if ($resource instanceof TenantAwareInterface) {
            $domain = $this->tenantManager->getTenant($resource->tenant)?->baseUrl;
        } else {
            $domain = $request?->getHost();
        }

        if ($domain !== null) {
            $url = sprintf('%s://%s%s', $request?->getScheme() ?? 'https', $domain, $url);
        }

        $data->set('url', $url);
        $data->set('target', $options['target']);
    }

    public static function getParentType(): ?string
    {
        return UrlColumnType::class;
    }

    public static function getName(): ?string
    {
        return 'tenant_aware_url';
    }
}
