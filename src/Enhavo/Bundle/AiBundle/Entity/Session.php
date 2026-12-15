<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\AiBundle\Model\MessageInterface;
use Enhavo\Bundle\AiBundle\Model\SessionInterface;
use Enhavo\Bundle\ResourceBundle\Entity\IdentifiableTrait;
use Enhavo\Bundle\ResourceBundle\Entity\TimestampableTrait;

class Session implements SessionInterface
{
    use IdentifiableTrait;
    use TimestampableTrait;

    public ?string $title = null;

    public ?string $agent = 'default';

    /** @var Collection<int, MessageInterface> */
    public Collection $messages;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
    }

    public function addMessage(MessageInterface $message): void
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->session = $this;
        }
    }

    public function removeMessage(MessageInterface $message): void
    {
        if ($this->messages->removeElement($message)) {
            $message->session = null;
        }
    }
}
