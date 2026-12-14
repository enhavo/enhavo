<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NavigationBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Navigation
{
    /**
     * @var int
     */
    private $id;

    /**
     * @var string
     */
    public $name;

    /**
     * @var string
     */
    public $code;

    /**
     * @var Collection
     */
    private $nodes;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->nodes = new ArrayCollection();
    }

    /**
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Add nodes
     *
     * @return Navigation
     */
    public function addNode(Node $node)
    {
        $node->navigation = $this;
        $this->nodes[] = $node;

        return $this;
    }

    /**
     * Remove nodes
     */
    public function removeNode(Node $node)
    {
        $node->navigation = null;
        $this->nodes->removeElement($node);
    }

    /**
     * Get nodes
     *
     * @return Collection
     */
    public function getNodes()
    {
        return $this->nodes;
    }
}
