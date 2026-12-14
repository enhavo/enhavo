<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ContentBundle\Entity;

use Enhavo\Bundle\ContentBundle\Content\Publishable;
use Enhavo\Bundle\ContentBundle\Content\PublishableTrait;
use Enhavo\Bundle\ContentBundle\Sitemap\SitemapInterface;
use Enhavo\Bundle\FrameworkBundle\Entity\TimestampableTrait;
use Enhavo\Bundle\FrameworkBundle\Model\Timestampable;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\RoutingBundle\Model\Routeable;
use Enhavo\Bundle\RoutingBundle\Model\RouteInterface;
use Enhavo\Bundle\RoutingBundle\Model\Slugable;

abstract class Content implements Publishable, Routeable, Slugable, SitemapInterface, Timestampable
{
    use PublishableTrait;
    use TimestampableTrait;

    protected ?int $id = null;
    public ?string $title = null;
    public ?string $slug = null;
    public ?string $metaDescription = null;
    public ?string $pageTitle = null;
    public bool $noIndex = false;
    public bool $noFollow = false;
    public ?FileInterface $openGraphImage = null;
    public ?string $openGraphTitle = null;
    public ?string $openGraphDescription = null;
    public ?RouteInterface $route = null;
    public ?string $canonicalUrl = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPublic(): ?bool
    {
        return $this->public;
    }

    public function __toString()
    {
        return (string) $this->title;
    }
}
