<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MediaBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\MediaBundle\Content\ContentInterface;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;

class File implements FileInterface
{
    private ?int $id = null;
    public ?string $mimeType = null;
    public ?string $extension = null;
    public ?int $order = null;
    private ?string $filename = null;
    private array $parameters = [];
    private bool $garbage = false;
    public ?\DateTime $garbageTimestamp;
    public ?ContentInterface $content = null;
    public ?string $token = null;
    public ?string $checksum = null;
    public ?\DateTime $createdAt = null;
    public ?\DateTime $garbageCheckedAt = null;
    private Collection $formats;

    public function __construct()
    {
        $this->formats = new ArrayCollection();
    }

    public function getId()
    {
        return $this->id;
    }

    public function __toString()
    {
        return (string) $this->id;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function setFilename(string $filename): void
    {
        $this->filename = $filename;
    }

    public function setBasename(string $basename): void
    {
        $info = pathinfo($basename);
        $this->setFilename($info['filename']);

        $this->extension = $info['extension'] ?? null;
    }

    public function getBasename(): string
    {
        return $this->extension ? $this->filename.'.'.$this->extension : $this->filename;
    }

    public function setParameter(string $key, mixed $value): void
    {
        if (!$this->parameters) {
            $this->parameters = [];
        }

        $this->parameters[$key] = $value;
    }

    public function getParameter(string $key): mixed
    {
        if (!$this->parameters) {
            $this->parameters = [];
        }

        return $this->parameters[$key] ?? null;
    }

    public function getParameters(): array
    {
        if (!$this->parameters) {
            $this->parameters = [];
        }

        return $this->parameters;
    }

    public function setParameters(array $parameters): void
    {
        $this->parameters = array_merge($this->parameters, $parameters);
    }

    public function isGarbage(): bool
    {
        return $this->garbage;
    }

    public function setGarbage(bool $garbage, ?\DateTime $garbageTimestamp = null): void
    {
        $this->garbage = $garbage;

        if (null == $garbageTimestamp) {
            $garbageTimestamp = new \DateTime();
        }
        $this->garbageTimestamp = $garbageTimestamp;
    }

    public function isImage(): bool
    {
        return 'image' == strtolower(substr($this->mimeType, 0, 5));
    }

    public function getFormats(): ArrayCollection|Collection
    {
        return $this->formats;
    }

    public function addFormat(Format $format): void
    {
        $this->formats->add($format);
        $format->file = $this;
    }

    public function removeFormat(Format $format): void
    {
        $this->formats->removeElement($format);
        $format->file = null;
    }

    public function getShortChecksum(): string
    {
        return substr($this->checksum, 0, 8);
    }
}
