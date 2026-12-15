<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Id\IdentityGenerator;
use Doctrine\ORM\Mapping\ClassMetadata;
use Enhavo\Bundle\ResourceBundle\Doctrine\IdentifiableTraitEventListener;
use Enhavo\Bundle\ResourceBundle\Entity\IdentifiableTrait;
use PHPUnit\Framework\TestCase;

class IdentifiableTraitEventListenerTest extends TestCase
{
    private function load(string $class, ?callable $configure = null): ClassMetadata
    {
        $metadata = new ClassMetadata($class);
        if ($configure) {
            $configure($metadata);
        }

        (new IdentifiableTraitEventListener())->loadClassMetadata(new LoadClassMetadataEventArgs($metadata, $this->createStub(EntityManagerInterface::class)));

        return $metadata;
    }

    public function testMapsFields(): void
    {
        $metadata = $this->load(IdentifiableTraitEventListenerEntity::class);

        $this->assertSame(['id'], $metadata->getIdentifier());
        $this->assertSame('integer', $metadata->getFieldMapping('id')->type);
        $this->assertTrue($metadata->isIdGeneratorIdentity());
        $this->assertInstanceOf(IdentityGenerator::class, $metadata->idGenerator);
        $this->assertSame('string', $metadata->getFieldMapping('uuid')->type);
        $this->assertSame(36, $metadata->getFieldMapping('uuid')->length);
        $this->assertTrue($metadata->getFieldMapping('uuid')->unique);
        $this->assertTrue($metadata->getFieldMapping('uuid')->nullable);
    }

    public function testIgnoresClassWithoutTrait(): void
    {
        $metadata = $this->load(\stdClass::class);

        $this->assertSame([], $metadata->getIdentifier());
        $this->assertFalse($metadata->hasField('uuid'));
    }

    public function testKeepsIdentifierMappedByTheEntity(): void
    {
        $metadata = $this->load(IdentifiableTraitEventListenerEntity::class, function (ClassMetadata $metadata) {
            $metadata->mapField(['fieldName' => 'id', 'type' => 'bigint', 'id' => true]);
        });

        $this->assertSame('bigint', $metadata->getFieldMapping('id')->type);
        $this->assertTrue($metadata->hasField('uuid'));
    }

    private function prePersist(object $entity): void
    {
        (new IdentifiableTraitEventListener())->prePersist(new PrePersistEventArgs($entity, $this->createStub(EntityManagerInterface::class)));
    }

    public function testPrePersistGeneratesUuid(): void
    {
        $entity = new IdentifiableTraitEventListenerEntity();
        $this->prePersist($entity);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $entity->uuid);
    }

    public function testPrePersistKeepsUuid(): void
    {
        $entity = new IdentifiableTraitEventListenerEntity();
        $entity->uuid = 'existing';
        $this->prePersist($entity);

        $this->assertSame('existing', $entity->uuid);
    }

    public function testPrePersistIgnoresClassWithoutTrait(): void
    {
        $entity = new \stdClass();
        $this->prePersist($entity);

        $this->assertFalse(isset($entity->uuid));
    }
}

class IdentifiableTraitEventListenerEntity
{
    use IdentifiableTrait;
}
