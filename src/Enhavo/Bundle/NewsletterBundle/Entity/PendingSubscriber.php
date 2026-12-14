<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NewsletterBundle\Entity;

use Enhavo\Bundle\NewsletterBundle\Model\SubscriberInterface;

/**
 * Class PendingSubscriber
 */
class PendingSubscriber
{
    /**
     * @var int
     */
    private $id;

    /**
     * @var string
     */
    public $email;

    /**
     * @var \DateTime
     */
    public $createdAt;

    /**
     * @var string
     */
    public $confirmationToken;

    /**
     * @var string
     */
    public $subscription;

    public ?SubscriberInterface $data = null;

    /**
     * Get id
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    public function __toString()
    {
        return $this->email;
    }
}
