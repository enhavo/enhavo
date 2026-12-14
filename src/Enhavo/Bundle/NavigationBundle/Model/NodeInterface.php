<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NavigationBundle\Model;

use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\NavigationBundle\Entity\Navigation;

interface NodeInterface
{
    /**
     * Get id
     *
     * @return int
     */
    public function getId();

    /**
     * Add children
     */
    public function addChild(NodeInterface $children);

    /**
     * Remove children
     */
    public function removeChild(NodeInterface $children);

    /**
     * Get children
     *
     * @return Collection
     */
    public function getChildren();

    /**
     * Get Descendants
     *
     * @return NodeInterface[]
     */
    public function getDescendants();

    /**
     * Set parent
     */
    public function setParent(?NodeInterface $parent = null);

    /**
     * Get parent
     *
     * @return NodeInterface
     */
    public function getParent();

    public ?Navigation $navigation { get; set; }
    public ?int $position { get; set; }
    public ?string $label { get; set; }
    public ?string $name { get; set; }
    public function getSubject(): ?SubjectInterface;

    public function setSubject(?SubjectInterface $navItem): void;

    public ?int $subjectId { get; set; }
    public ?string $subjectClass { get; set; }
}
