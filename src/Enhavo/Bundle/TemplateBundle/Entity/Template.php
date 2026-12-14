<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\TemplateBundle\Entity;

use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Enhavo\Bundle\RoutingBundle\Entity\Route;
use Enhavo\Bundle\RoutingBundle\Model\Routeable;
use Enhavo\Bundle\RoutingBundle\Model\RouteInterface;

class Template implements Routeable
{
    /**
     * @var int
     */
    private $id;

    /**
     * @var string
     */
    public $code;

    /**
     * @var NodeInterface
     */
    private $content;

    /**
     * @var Route
     */
    public ?RouteInterface $route = null;

    public ?\Enhavo\Bundle\TemplateBundle\Template\Template $template = null;

    /**
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set content
     *
     * @return Template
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
}
