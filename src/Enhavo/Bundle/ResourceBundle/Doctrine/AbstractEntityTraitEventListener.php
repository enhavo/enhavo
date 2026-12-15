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

use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * Maps the fields of an entity trait, so an entity using the trait needs no mapping for its fields,
 * whatever mapping driver it uses. A field the entity maps itself (or inherits) is left as it is.
 * Subclasses may also fill the values of the fields on lifecycle events.
 */
abstract class AbstractEntityTraitEventListener
{
    /** @var array<string, bool> */
    private array $usesTrait = [];

    public function loadClassMetadata(LoadClassMetadataEventArgs $args): void
    {
        /** @var ClassMetadata $metadata */
        $metadata = $args->getClassMetadata();
        if ($metadata->isEmbeddedClass) {
            return;
        }

        if (!$this->usesTrait($metadata->getName())) {
            return;
        }

        $this->map($metadata);
    }

    /**
     * The FQCN of the trait whose fields this listener maps.
     */
    abstract protected function getTrait(): string;

    abstract protected function map(ClassMetadata $metadata): void;

    protected function mapField(ClassMetadata $metadata, string $fieldName, string $type, array $options = []): void
    {
        if ($metadata->hasField($fieldName) || $metadata->hasAssociation($fieldName)) {
            return;
        }

        $metadata->mapField(array_merge([
            'fieldName' => $fieldName,
            'type' => $type,
            'nullable' => true,
        ], $options));
    }

    protected function usesTrait(object|string $class): bool
    {
        $class = is_object($class) ? $class::class : $class;

        return $this->usesTrait[$class] ??= isset($this->getTraits($class)[$this->getTrait()]);
    }

    /**
     * class_uses() ignores the traits of parent classes and traits used by traits, so they are collected here.
     *
     * @return array<string, string>
     */
    private function getTraits(string $class): array
    {
        $traits = [];
        do {
            $stack = class_uses($class);
            while ($trait = array_pop($stack)) {
                if (!isset($traits[$trait])) {
                    $traits[$trait] = $trait;
                    $stack = array_merge($stack, class_uses($trait));
                }
            }
        } while ($class = get_parent_class($class));

        return $traits;
    }
}
