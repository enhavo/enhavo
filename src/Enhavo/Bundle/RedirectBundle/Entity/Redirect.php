<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\RedirectBundle\Entity;

use Enhavo\Bundle\RedirectBundle\Model\RedirectInterface;
use Enhavo\Bundle\RoutingBundle\Model\RouteInterface;

class Redirect implements RedirectInterface
{
    private ?int $id = null;
    public ?string $from = null;
    public ?string $to = null;
    public ?int $code = null;
    public ?RouteInterface $route = null;

    public function getId(): ?int
    {
        return $this->id;
    }
}
