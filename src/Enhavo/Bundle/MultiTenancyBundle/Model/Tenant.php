<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MultiTenancyBundle\Model;

class Tenant implements TenantInterface
{
    public ?string $key = null;

    public ?string $name = null;

    public ?string $role = null;

    public ?string $baseUrl = null;

    /** @var string[] */
    public array $domains = [];

    public ?string $locale = null;
}
