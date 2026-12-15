<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\UserBundle\TwoFactor;

use Enhavo\Bundle\UserBundle\Security\Authentication\Badge\ApiTokenBadge;
use Scheb\TwoFactorBundle\Security\TwoFactor\AuthenticationContextInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Condition\TwoFactorConditionInterface;

/**
 * Requests authenticated with an api token (Bearer token) are machine clients
 * and can't answer a 2fa challenge, so two-factor authentication is skipped for them.
 */
class ApiTokenTwoFactorCondition implements TwoFactorConditionInterface
{
    public function shouldPerformTwoFactorAuthentication(AuthenticationContextInterface $context): bool
    {
        return !$context->getPassport()->hasBadge(ApiTokenBadge::class);
    }
}
