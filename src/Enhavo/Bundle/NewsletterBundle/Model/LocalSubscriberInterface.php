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

/**
 * Interface LocalSubscriberInterface
 *
 * @method getGroups() ArrayCollection|Collection
 */
interface LocalSubscriberInterface extends GroupAwareInterface
{
    public ?string $email { get; set; }
    public ?\DateTime $createdAt { get; set; }
    public ?string $subscription { get; set; }
    public ?string $token { get; set; }
}
