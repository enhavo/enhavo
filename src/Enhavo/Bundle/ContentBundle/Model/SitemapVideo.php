<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ContentBundle\Model;

/**
 * SitemapVideo.php
 *
 * @since 05/07/16
 *
 * @author gseidel
 */
class SitemapVideo
{
    /**
     * @var string
     */
    public $thumbnailLocation;

    /**
     * @var string
     */
    public $title;

    /**
     * @var string
     */
    public $description;

    /**
     * @var string
     */
    public $contentLocation;

    /**
     * @var string
     */
    public $playerLocation;

    /**
     * @var string
     */
    public $duration;

    /**
     * @var \DateTime
     */
    public $expirationDate;
}
