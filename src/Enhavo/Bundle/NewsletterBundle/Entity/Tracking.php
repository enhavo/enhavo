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

class Tracking
{
    public const TRACKING_OPEN = 'open';
    public const TRACKING_BOUNCE = 'bounce';

    /**
     * @var int
     */
    private $id;

    public ?\DateTime $date = null;

    public ?Receiver $receiver = null;

    public ?string $type = null;

    /**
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
        $this->subscriber = new ArrayCollection();
        $this->date = new \DateTime();
    }
}
