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
use Enhavo\Bundle\NavigationBundle\Model\NodeInterface;
use Enhavo\Bundle\NavigationBundle\Model\SubjectInterface;

class Node implements NodeInterface
{
    /** @var int|null */
    private $id;

    public ?string $name = null;

    /** @var Collection */
    private $children;

    /** @var NodeInterface */
    private $parent;

    /** @var SubjectInterface|null */
    private $subject;

    public ?int $subjectId = null;

    public ?string $subjectClass = null;

    public ?Navigation $navigation = null;

    public ?int $position = null;

    public ?string $label = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->children = new ArrayCollection();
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

    /**
     * Add children
     *
     * @return Node
     */
    public function addChild(NodeInterface $children)
    {
        $this->children[] = $children;
        $children->setParent($this);

        return $this;
    }

    /**
     * Remove children
     */
    public function removeChild(NodeInterface $children)
    {
        $children->setParent(null);
        $this->children->removeElement($children);
    }

    /**
     * Get children
     *
     * @return Collection
     */
    public function getChildren()
    {
        return $this->children;
    }

    /**
     * Get Descendants
     *
     * @return NodeInterface[]
     */
    public function getDescendants()
    {
        $descendants = [];
        $children = $this->getChildren();
        foreach ($children as $child) {
            $descendants[] = $child;
            foreach ($child->getDescendants() as $descendant) {
                $descendants[] = $descendant;
            }
        }

        return $descendants;
    }

    /**
     * Set parent
     *
     * @return Node
     */
    public function setParent(?NodeInterface $parent = null)
    {
        if (null === $parent && null !== $this->parent && $this->parent->getChildren()->contains($this)) {
            $parent = $this->parent;
            $this->parent = null;
            $parent->removeChild($this);

            return $this;
        }

        $this->parent = $parent;

        if (null !== $parent && !$parent->getChildren()->contains($this)) {
            $parent->addChild($this);
        }

        return $this;
    }

    /**
     * Get parent
     *
     * @return NodeInterface
     */
    public function getParent()
    {
        return $this->parent;
    }

    /**
     * @return object|null
     */
    public function getSubject(): ?SubjectInterface
    {
        return $this->subject;
    }

    public function setSubject(?SubjectInterface $subject): void
    {
        if (null === $subject && null !== $this->subject) {
            $this->subject->setNode(null);
        }
        $this->subject = $subject;
        $this->subject->setNode($this);
    }
}
