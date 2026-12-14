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
 * SitemapUrl.php
 *
 * @since 05/07/16
 *
 * @author gseidel
 */
class SitemapUrl
{
    /**
     * @var string
     */
    public $location;

    /**
     * @var \DateTime
     */
    public $lastModified;

    /**
     * @var SitemapImage[]
     */
    public $images = [];

    /**
     * @var SitemapVideo[]
     */
    public $videos = [];

    /**
     * @param SitemapImage[] $image
     */
    public function addImage($image)
    {
        $this->images[] = $image;
    }

    public function addVideo($video)
    {
        $this->videos[] = $video;
    }
}
