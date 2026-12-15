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
use Doctrine\ORM\Mapping\ClassMetadata;
use Enhavo\Bundle\FrameworkBundle\Entity\TimestampableTrait;
use Enhavo\Bundle\FrameworkBundle\EventListener\TimestampableTraitEventListener;
use PHPUnit\Framework\TestCase;

class TimestampableTraitEventListenerTest extends TestCase
{
    private function load(string $class, ?callable $configure = null): ClassMetadata
    {
        $metadata = new ClassMetadata($class);
        if ($configure) {
            $configure($metadata);
        }

        (new TimestampableTraitEventListener())->loadClassMetadata(new LoadClassMetadataEventArgs($metadata, $this->createStub(EntityManagerInterface::class)));

        return $metadata;
    }

    public function testMapsFields(): void
    {
        $metadata = $this->load(TimestampableTraitEventListenerEntity::class);

        $this->assertSame('datetime', $metadata->getFieldMapping('createdAt')->type);
        $this->assertTrue($metadata->getFieldMapping('createdAt')->nullable);
        $this->assertSame('datetime', $metadata->getFieldMapping('updatedAt')->type);
        $this->assertTrue($metadata->getFieldMapping('updatedAt')->nullable);
    }

    public function testMapsTraitOfParentClassAndTrait(): void
    {
        $this->assertTrue($this->load(TimestampableTraitEventListenerChild::class)->hasField('createdAt'));
        $this->assertTrue($this->load(TimestampableTraitEventListenerNested::class)->hasField('createdAt'));
    }

    public function testIgnoresClassWithoutTrait(): void
    {
        $this->assertFalse($this->load(\stdClass::class)->hasField('createdAt'));
    }

    public function testKeepsFieldsMappedByTheEntity(): void
    {
        $metadata = $this->load(TimestampableTraitEventListenerEntity::class, function (ClassMetadata $metadata) {
            $metadata->mapField(['fieldName' => 'createdAt', 'type' => 'datetime_immutable']);
        });

        $this->assertSame('datetime_immutable', $metadata->getFieldMapping('createdAt')->type);
        $this->assertNotTrue($metadata->getFieldMapping('createdAt')->nullable);
    }
}

trait TimestampableTraitEventListenerTrait
{
    use TimestampableTrait;
}

class TimestampableTraitEventListenerEntity
{
    use TimestampableTrait;
}

class TimestampableTraitEventListenerChild extends TimestampableTraitEventListenerEntity
{
}

class TimestampableTraitEventListenerNested
{
    use TimestampableTraitEventListenerTrait;
}
