<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\EventListener;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\ClassMetadata;
use Enhavo\Bundle\FrameworkBundle\Entity\TimestampableTrait;

class TimestampableTraitEventListener extends AbstractEntityTraitEventListener
{
    protected function getTrait(): string
    {
        return TimestampableTrait::class;
    }

    protected function map(ClassMetadata $metadata): void
    {
        $this->mapField($metadata, 'createdAt', Types::DATETIME_MUTABLE);
        $this->mapField($metadata, 'updatedAt', Types::DATETIME_MUTABLE);
    }
}
