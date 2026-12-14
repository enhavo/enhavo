<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\RedirectBundle\Model;

use Enhavo\Bundle\RoutingBundle\Model\Routeable;
use Enhavo\Bundle\RoutingBundle\Model\RouteInterface;

interface RedirectInterface extends Routeable
{
    public ?string $from { get; set; }
    public ?string $to { get; set; }
    public ?int $code { get; set; }
    public ?RouteInterface $route { get; set; }
}
