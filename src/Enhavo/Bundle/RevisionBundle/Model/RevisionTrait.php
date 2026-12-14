<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\RevisionBundle\Model;

use Doctrine\Common\Collections\Collection;
use Symfony\Component\Security\Core\User\UserInterface;

trait RevisionTrait
{
    public ?\DateTime $revisionDate = null;
    public ?string $revisionState = null;
    private ?array $revisionParameters = [];
    public ?RevisionInterface $revisionSubject = null;
    public ?UserInterface $revisionUser = null;
    private Collection $revisions;

    public function getRevisionParameters(): array
    {
        return $this->revisionParameters === null ? [] : $this->revisionParameters;
    }

    public function setRevisionParameters(array $revisionParameters = []): void
    {
        $this->revisionParameters = $revisionParameters;
    }

    public function getRevisions(): Collection
    {
        return $this->revisions;
    }
}
