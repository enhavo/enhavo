<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NewsletterBundle\Model;

interface SubscriberInterface
{
    public ?string $email { get; set; }
    public ?string $confirmationToken { get; set; }
    public ?\DateTime $createdAt { get; set; }
    public ?string $subscription { get; set; }
}
