<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Id\IdentityGenerator;
use Doctrine\ORM\Mapping\ClassMetadata;
use Enhavo\Bundle\ResourceBundle\Entity\IdentifiableTrait;
use Symfony\Component\Uid\Uuid;

class IdentifiableTraitEventListener extends AbstractEntityTraitEventListener
{
    protected function getTrait(): string
    {
        return IdentifiableTrait::class;
    }

    protected function map(ClassMetadata $metadata): void
    {
        if ([] === $metadata->identifier && !$metadata->hasField('id')) {
            $metadata->mapField([
                'fieldName' => 'id',
                'type' => Types::INTEGER,
                'id' => true,
            ]);
            // the id generator is already set up when this event is dispatched, so it is set here
            $metadata->setIdGeneratorType(ClassMetadata::GENERATOR_TYPE_IDENTITY);
            $metadata->setIdGenerator(new IdentityGenerator());
        }

        $this->mapField($metadata, 'uuid', Types::STRING, ['length' => 36, 'unique' => true]);
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($this->usesTrait($entity) && null === $entity->uuid) {
            $entity->uuid = Uuid::v4()->toRfc4122();
        }
    }
}
