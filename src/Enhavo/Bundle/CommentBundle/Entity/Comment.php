<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\CommentBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\CommentBundle\Model\CommentInterface;
use Enhavo\Bundle\CommentBundle\Model\CommentSubjectInterface;
use Enhavo\Bundle\UserBundle\Model\UserInterface;

class Comment implements CommentInterface
{
    private ?int $id = null;

    public ?Thread $thread = null;

    public ?Comment $parent = null;

    /** @var Collection|Comment[] */
    private Collection $children;

    public ?string $comment;

    public \DateTime $createdAt;

    public ?\DateTime $publishedAt = null;

    private string $state = CommentInterface::STATE_PENDING;

    public ?string $email = null;

    public ?string $name = null;

    public ?UserInterface $user = null;

    private bool $stateChanged = false;

    /**
     * Comment constructor.
     */
    public function __construct()
    {
        $this->children = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    /**
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @return Comment[]|Collection
     */
    public function getChildren()
    {
        return $this->children;
    }

    public function addChild(Comment $child)
    {
        $child->parent = $this;
        $this->children[] = $child;
    }

    public function removeChild(Comment $child)
    {
        $child->parent = null;
        $this->children->removeElement($child);
    }

    public function publish(): CommentInterface
    {
        $this->publishedAt = new \DateTime();
        $this->state = CommentInterface::STATE_PUBLISH;

        return $this;
    }

    public function deny(): CommentInterface
    {
        $this->state = CommentInterface::STATE_DENY;

        return $this;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): void
    {
        if ($state != $this->state) {
            $this->stateChanged = true;
        }
        $this->state = $state;
    }

    public function getSubject(): CommentSubjectInterface
    {
        $parents = $this->getParents();
        if (count($parents) > 0) {
            return $parents[count($parents) - 1]->thread->subject;
        }

        return $this->thread->subject;
    }

    /**
     * @return CommentInterface[]
     */
    public function getParents()
    {
        $parents = [];
        $parent = $this->parent;
        do {
            if ($parent) {
                $parents[] = $parent;
            } else {
                break;
            }
        } while ($parent = $parent->parent);

        return $parents;
    }

    public function isStateChanged(): bool
    {
        return $this->stateChanged;
    }
}
