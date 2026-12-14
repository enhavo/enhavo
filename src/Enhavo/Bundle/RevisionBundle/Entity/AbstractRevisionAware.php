<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\RevisionBundle\Entity;

use Enhavo\Bundle\RevisionBundle\Model\RevisionInterface;

abstract class AbstractRevisionAware
{
    private ?int $id = null;
    public ?RevisionInterface $subject = null;
    public ?int $subjectId = null;
    public ?string $subjectClass = null;
    public ?string $title = null;
    public ?\DateTime $date = null;
    public ?string $resourceAlias = null;

    public function getId(): ?int
    {
        return $this->id;
    }
}
