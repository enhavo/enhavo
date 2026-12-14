<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\TaxonomyBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\TaxonomyBundle\Model\TermInterface;

class Term implements TermInterface
{
    private ?int $id = null;
    public ?string $name = null;
    public ?Taxonomy $taxonomy = null;
    public ?int $position = null;
    public ?string $slug = null;
    public ?string $text = null;
    public ?Term $parent = null;

    /** @var Term[]|Collection */
    private $children;

    public function __construct()
    {
        $this->children = new ArrayCollection();
    }

    public function getId()
    {
        return $this->id;
    }

    public function __toString()
    {
        if ($this->name) {
            return $this->name;
        }

        return '';
    }

    public function getParents(): array
    {
        $parents = [];
        $parent = $this->parent;
        while (null !== $parent) {
            $parents[] = $parent;
            $parent = $parent->parent;
        }

        return $parents;
    }

    public function addChildren(TermInterface $child)
    {
        $this->children->add($child);
        $child->parent = $this;
    }

    public function removeChildren(TermInterface $children)
    {
        $this->children->removeElement($children);
        $children->parent = null;
    }

    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function getDescendants(): Collection
    {
        $descendants = [];
        $children = $this->getChildren();
        foreach ($children as $child) {
            $descendants[] = $child;
            foreach ($child->getDescendants() as $descendant) {
                $descendants[] = $descendant;
            }
        }

        return new ArrayCollection($descendants);
    }
}
