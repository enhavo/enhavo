<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NewsletterBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Enhavo\Bundle\FrameworkBundle\Entity\TimestampableTrait;
use Enhavo\Bundle\FrameworkBundle\Model\Timestampable;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\NewsletterBundle\Model\NewsletterInterface;
use Enhavo\Bundle\RoutingBundle\Model\Slugable;

/**
 * Newsletter
 */
class Newsletter implements Slugable, NewsletterInterface, Timestampable
{
    use TimestampableTrait;
    private ?int $id = null;
    public ?string $slug = null;
    public ?string $subject = null;
    private ?NodeInterface $content = null;
    public ?\DateTime $startAt = null;
    public ?\DateTime $finishAt = null;
    public ?string $template = null;
    private Collection $groups;
    private Collection $receivers;
    public string $state = NewsletterInterface::STATE_CREATED;
    private Collection $attachments;

    public function __construct()
    {
        $this->receivers = new ArrayCollection();
        $this->groups = new ArrayCollection();
        $this->attachments = new ArrayCollection();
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
     * Set content
     *
     * @return Newsletter
     */
    public function setContent(NodeInterface $content)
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

    /**
     * @return Collection|Group[]
     */
    public function getGroups(): Collection
    {
        return $this->groups;
    }

    public function addGroup($group)
    {
        $this->groups->add($group);
    }

    public function removeGroup($group)
    {
        $this->groups->removeElement($group);
    }

    /**
     * @return $this|NewsletterInterface
     */
    public function addReceiver(Receiver $receiver)
    {
        $this->receivers[] = $receiver;
        $receiver->newsletter = $this;

        return $this;
    }

    public function removeReceiver(Receiver $receiver)
    {
        $this->receivers->removeElement($receiver);
        $receiver->newsletter = null;
    }

    /**
     * @return ArrayCollection|Collection|Receiver[]
     */
    public function getReceivers()
    {
        return $this->receivers;
    }

    public function addAttachment(FileInterface $attachment)
    {
        $this->attachments[] = $attachment;
    }

    public function removeAttachment(FileInterface $attachment)
    {
        $this->attachments->removeElement($attachment);
    }

    /**
     * @return ArrayCollection|Collection|FileInterface[]
     */
    public function getAttachments()
    {
        return $this->attachments;
    }

    public function isPrepared(): bool
    {
        return NewsletterInterface::STATE_CREATED != $this->state;
    }

    public function isSent()
    {
        return NewsletterInterface::STATE_SENT == $this->state;
    }
}
