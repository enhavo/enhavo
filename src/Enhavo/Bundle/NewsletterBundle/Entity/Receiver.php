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
use Enhavo\Bundle\NewsletterBundle\Model\NewsletterInterface;

class Receiver
{
    /**
     * @var int
     */
    private $id;

    public ?string $email = null;

    public ?\DateTime $createdAt = null;

    public ?\DateTime $sentAt = null;

    public array $parameters = [];

    public ?string $token = null;

    /**
     * @var Collection
     */
    private $tracking;

    public ?NewsletterInterface $newsletter = null;

    /**
     * Get id
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->tracking = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    public function addTracking(Tracking $tracking): void
    {
        $this->tracking[] = $tracking;
        $tracking->receiver = $this;
    }

    public function removeTracking(Tracking $tracking): void
    {
        $this->tracking->removeElement($tracking);
        $tracking->receiver = null;
    }

    /**
     * @return ArrayCollection|Collection
     */
    public function getTracking()
    {
        return $this->tracking;
    }

    public function isSent()
    {
        return null !== $this->sentAt;
    }

    public function trackOpen()
    {
        $tracking = new Tracking();
        $tracking->date = new \DateTime();
        $tracking->type = Tracking::TRACKING_OPEN;
        $tracking->receiver = $this;
        $this->addTracking($tracking);
    }
}
