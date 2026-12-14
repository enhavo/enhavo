<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\BlockBundle\Model;

use Doctrine\Common\Collections\Collection;

interface NodeInterface
{
    public const TYPE_ROOT = 'root';
    public const TYPE_BLOCK = 'block';
    public const TYPE_LIST = 'list';

    /**
     * @return int
     */
    public function getId();

    public function setParent(NodeInterface $node);

    /**
     * @return NodeInterface
     */
    public function getParent();

    public ?string $name { get; set; }
    /**
     * @return BlockInterface
     */
    public function getBlock();

    public function setBlock(?BlockInterface $block = null);

    public ?int $position { get; set; }
    /**
     * @return Collection|NodeInterface[]
     */
    public function getChildren();

    public function addChild(NodeInterface $child);

    public function removeChild(NodeInterface $child);

    public ?array $viewData { get; set; }
    public ?string $property { get; set; }
    public ?object $resource { get; set; }
    public ?bool $enable { get; set; }
    public ?string $type { get; set; }
    public ?string $template { get; set; }
    /**
     * @return NodeInterface[]
     */
    public function getParents();

    /**
     * @return NodeInterface
     */
    public function getRoot();

    /**
     * @return NodeInterface[]
     */
    public function getDescendants();

    /**
     * @return NodeInterface|null
     */
    public function getBefore();

    /**
     * @return NodeInterface|null
     */
    public function getNext();

    /**
     * @return NodeInterface[]
     */
    public function getSiblings();

    /**
     * @return NodeInterface[]
     */
    public function getNextSiblings();

    /**
     * @return NodeInterface[]
     */
    public function getBeforeSiblings();
}
