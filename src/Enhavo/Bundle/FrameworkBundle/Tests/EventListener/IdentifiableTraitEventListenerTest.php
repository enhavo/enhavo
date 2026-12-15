<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tests\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Id\IdentityGenerator;
use Doctrine\ORM\Mapping\ClassMetadata;
use Enhavo\Bundle\FrameworkBundle\Entity\IdentifiableTrait;
use Enhavo\Bundle\FrameworkBundle\EventListener\IdentifiableTraitEventListener;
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
}

class IdentifiableTraitEventListenerEntity
{
    use IdentifiableTrait;
}
