<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\BlockBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\BlockBundle\Model\BlockInterface;
use Enhavo\Bundle\BlockBundle\Model\CustomNameInterface;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Block
 */
class Node implements NodeInterface, CustomNameInterface
{
    /** @var int */
    private $id;

    public string $uuid;

    public ?int $position = null;

    /** @var NodeInterface */
    private $parent;

    /** @var NodeInterface[]|Collection */
    private $children;

    public ?string $name = null;

    /** @var BlockInterface */
    private $block;

    public ?int $blockId = null;

    public ?string $blockClass = null;

    public ?array $viewData = null;

    public ?string $property = null;

    public ?object $resource = null;

    public ?bool $enable = null;

    public ?string $type = null;

    public ?string $template = null;

    public function __construct()
    {
        $this->children = new ArrayCollection();
        $this->uuid = Uuid::v4();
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
     * Set container
     *
     * @return Node
     */
    public function setParent(?NodeInterface $parent)
    {
        $this->parent = $parent;

        if (null === $parent) {
            $this->setBlock(null);
            $this->blockId = null;
            $this->blockClass = null;
        }

        return $this;
    }

    public function getParent(): ?NodeInterface
    {
        return $this->parent;
    }

    public function getBlock(): ?BlockInterface
    {
        return $this->block;
    }

    public function setBlock(?BlockInterface $block = null)
    {
        if ($this->block) {
            $this->block->setNode(null);
        }

        if ($block) {
            $this->type = NodeInterface::TYPE_BLOCK;
            $block->setNode($this);
        }

        $this->block = $block;
    }

    /**
     * @return Collection|NodeInterface[]
     */
    public function getChildren()
    {
        return $this->children;
    }

    public function addChild(NodeInterface $child)
    {
        $this->children->add($child);
        $child->setParent($this);
    }

    public function removeChild(NodeInterface $child)
    {
        $this->children->removeElement($child);
        $child->setParent(null);
    }

    /**
     * @return NodeInterface[]
     */
    public function getParents()
    {
        $parents = [];
        $parent = $this->getParent();
        do {
            if ($parent) {
                $parents[] = $parent;
            } else {
                break;
            }
        } while ($parent = $parent->getParent());

        return $parents;
    }

    /**
     * @return NodeInterface
     */
    public function getRoot()
    {
        if (self::TYPE_ROOT === $this->type) {
            return $this;
        }

        $parents = $this->getParents();

        return count($parents) ? array_pop($parents) : null;
    }

    /**
     * @return NodeInterface[]
     */
    public function getDescendants()
    {
        $data = [];
        foreach ($this->getChildren() as $child) {
            $data[] = $child;
            $descendants = $child->getDescendants();
            foreach ($descendants as $descendant) {
                $data[] = $descendant;
            }
        }

        return $data;
    }

    /**
     * @return NodeInterface|null
     */
    public function getBefore()
    {
        if ($this->parent) {
            $index = $this->parent->getChildren()->indexOf($this);
            $beforeIndex = $this->parent->getChildren()->indexOf($index - 1);
            if (false !== $beforeIndex) {
                return $this->parent->getChildren()->get($beforeIndex);
            }
        }

        return null;
    }

    /**
     * @return NodeInterface|null
     */
    public function getNext()
    {
        if ($this->parent) {
            $index = $this->parent->getChildren()->indexOf($this);
            $nextIndex = $this->parent->getChildren()->indexOf($index + 1);
            if (false !== $nextIndex) {
                return $this->parent->getChildren()->get($nextIndex);
            }
        }

        return null;
    }

    /**
     * @return NodeInterface[]
     */
    public function getSiblings()
    {
        $return = [];
        $siblings = array_reverse($this->getBeforeSiblings());
        foreach ($siblings as $sibling) {
            $return[] = $sibling;
        }

        $siblings = $this->getNextSiblings();
        foreach ($siblings as $sibling) {
            $return[] = $sibling;
        }

        return $return;
    }

    /**
     * @return NodeInterface[]
     */
    public function getNextSiblings()
    {
        $siblings = [];
        $sibling = $this->getNext();
        do {
            if ($sibling) {
                $siblings[] = $sibling;
            } else {
                break;
            }
        } while ($sibling = $sibling->getNext());

        return $siblings;
    }

    /**
     * @return NodeInterface[]
     */
    public function getBeforeSiblings()
    {
        $siblings = [];
        $sibling = $this->getBefore();
        do {
            if ($sibling) {
                $siblings[] = $sibling;
            } else {
                break;
            }
        } while ($sibling = $sibling->getBefore());

        return $siblings;
    }

    public function getCustomName(): ?string
    {
        if ($this->block instanceof CustomNameInterface) {
            return $this->block->getCustomName();
        }

        return null;
    }
}
