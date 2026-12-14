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

use Enhavo\Bundle\MediaBundle\Content\ContentInterface;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\MediaBundle\Model\FormatInterface;

class Format implements FormatInterface
{
    private ?int $id = null;
    public ?string $name = null;
    public array $parameters = [];
    public ?string $mimeType = null;
    public ?string $extension = null;
    public ?FileInterface $file = null;
    public ?ContentInterface $content = null;
    public ?\DateTime $lockAt = null;
    public ?string $checksum = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFilename(): string
    {
        return $this->file->getFilename();
    }

    public function getBasename(): string
    {
        $filename = $this->file->getFilename();
        if ($this->extension) {
            return sprintf('%s.%s', $filename, $this->extension);
        }

        return $filename;
    }
}
