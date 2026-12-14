<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\UserBundle\Model;

interface TwoFactorInterface
{
    public ?string $twoFactorMethod { get; set; }
    public ?string $twoFactorRecoveryCode { get; set; }
    public mixed $twoFactorSecretData { get; set; }
}
