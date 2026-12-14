<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\CalendarBundle\Entity;

use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Enhavo\Bundle\CalendarBundle\Model\AppointmentInterface;
use Enhavo\Bundle\ContentBundle\Entity\Content;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;

/**
 * Appointment
 */
class Appointment extends Content implements AppointmentInterface
{
    /**
     * @var string
     */
    public $teaser;

    /**
     * @var \DateTime
     */
    public $dateFrom;

    /**
     * @var \DateTime
     */
    public $dateTo;

    /**
     * @var NodeInterface
     */
    protected $content;

    public ?FileInterface $picture = null;

    /**
     * @var string
     */
    public $externalId;

    /**
     * @var string
     */
    public $locationLongitude;

    /**
     * @var string
     */
    public $locationLatitude;

    /**
     * @var string
     */
    public $locationName;

    /**
     * @var string
     */
    public $locationCity;

    /**
     * @var string
     */
    public $locationCountry;

    /**
     * @var string
     */
    public $locationStreet;

    /**
     * @var string
     */
    public $locationZip;

    /**
     * @var string
     */
    public $repeatRule;

    /**
     * @var string
     */
    public $importerName;

    /**
     * @var bool
     */
    public $notImporterHandled;

    /**
     * Set content
     *
     * @return Appointment
     */
    public function setContent(?NodeInterface $content = null)
    {
        $this->content = $content;
        if ($content) {
            $content->type = NodeInterface::TYPE_ROOT;
            $content->property = 'content';
            $content->resource = $this;
        }

        return $this;
    }

    /**
     * Get content
     *
     * @return NodeInterface
     */
    public function getContent()
    {
        return $this->content;
    }

    /**
     * @var string
     */
    public $condition;
}
