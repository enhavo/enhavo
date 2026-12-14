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
use Enhavo\Bundle\CommentBundle\Model\ThreadInterface;

class Thread implements ThreadInterface
{
    /**
     * @var int
     */
    private $id;

    /**
     * @var Comment[]
     */
    private $comments;

    public bool $enable = true;

    public ?CommentSubjectInterface $subject = null;

    public ?string $subjectClass = null;

    public ?int $subjectId = null;

    /**
     * Thread constructor.
     */
    public function __construct(?CommentSubjectInterface $subject = null)
    {
        $this->subject = $subject;
        $this->comments = new ArrayCollection();
    }

    /**
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    public function addComment(CommentInterface $comment)
    {
        $comment->thread = $this;
        $this->comments[] = $comment;
    }

    public function removeComment(CommentInterface $comment)
    {
        $comment->thread = null;
        $this->comments->removeElement($comment);
    }

    /**
     * @return CommentInterface[]|Collection
     */
    public function getComments(): Collection
    {
        return $this->comments;
    }
}
