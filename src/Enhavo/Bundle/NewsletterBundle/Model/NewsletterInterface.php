<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\NewsletterBundle\Model;

use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\BlockBundle\Model\NodeInterface;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\NewsletterBundle\Entity\Receiver;

interface NewsletterInterface
{
    public const STATE_CREATED = 'created';
    public const STATE_PREPARED = 'prepared';
    public const STATE_SENDING = 'sending';
    public const STATE_SENT = 'sent';

    /**
     * Get id
     *
     * @return int
     */
    public function getId();

    public ?string $subject { get; set; }
    /**
     * @return void
     */
    public function setContent(NodeInterface $content);

    /**
     * @return NodeInterface
     */
    public function getContent();

    public ?string $template { get; set; }
    /**
     * @return bool
     */
    public function isPrepared();

    /**
     * @return bool
     */
    public function isSent();

    public string $state { get; set; }
    /**
     * Add receiver
     *
     * @return NewsletterInterface
     */
    public function addReceiver(Receiver $receiver);

    /**
     * Remove receiver
     */
    public function removeReceiver(Receiver $receiver);

    /**
     * Get group
     *
     * @return Collection|Receiver[]
     */
    public function getReceivers();

    /**
     * Add attachments
     */
    public function addAttachment(FileInterface $attachments);

    /**
     * Remove attachments
     */
    public function removeAttachment(FileInterface $attachments);

    /**
     * Get attachments
     *
     * @return Collection
     */
    public function getAttachments();

    public ?\DateTime $startAt { get; set; }
    public ?\DateTime $finishAt { get; set; }
    public ?\DateTime $createdAt { get; set; }
}
