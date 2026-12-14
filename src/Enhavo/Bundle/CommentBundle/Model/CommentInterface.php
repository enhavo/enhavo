<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\CommentBundle\Model;

use Enhavo\Bundle\CommentBundle\Entity\Thread;

interface CommentInterface
{
    public const STATE_PENDING = 'pending';
    public const STATE_PUBLISH = 'publish';
    public const STATE_DENY = 'deny';

    public ?Thread $thread { get; set; }
    public function publish(): self;

    public function deny(): self;

    public function getSubject(): CommentSubjectInterface;

    public function isStateChanged(): bool;

    public function getState(): string;

    public function setState(string $state): void;
}
