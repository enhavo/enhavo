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

class Subscriber implements SubscriberInterface
{
    public ?string $email = null;

    public ?\DateTime $createdAt = null;

    public ?string $subscription = null;

    public ?string $confirmationToken = null;

    public function __toString()
    {
        return $this->email;
    }
}
