<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\UserBundle\Security\Authentication\Badge;

use Symfony\Component\Security\Http\Authenticator\Passport\Badge\BadgeInterface;

/**
 * Marks a passport that was authenticated with an api token (Bearer token).
 */
class ApiTokenBadge implements BadgeInterface
{
    public function isResolved(): bool
    {
        return true;
    }
}
