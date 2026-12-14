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

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\NewsletterBundle\Model\GroupInterface;
use Enhavo\Bundle\NewsletterBundle\Model\LocalSubscriberInterface;

/**
 * Subscriber
 */
class LocalSubscriber implements LocalSubscriberInterface
{
    /**
     * @var int
     */
    private $id;

    public ?string $email = null;

    public ?\DateTime $createdAt = null;

    /**
     * @var Collection
     */
    private $groups;

    public ?string $subscription = null;

    /**
     * @var string
     */
    public $condition;

    public ?string $token = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->groups = new ArrayCollection();
    }

    /**
     * Get id
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    public function addGroup(GroupInterface $group): void
    {
        $this->groups[] = $group;
    }

    public function removeGroup(GroupInterface $group): void
    {
        $this->groups->removeElement($group);
    }

    /**
     * @return ArrayCollection|Collection
     */
    public function getGroups()
    {
        return $this->groups;
    }

    public function __toString()
    {
        return $this->email;
    }
}
