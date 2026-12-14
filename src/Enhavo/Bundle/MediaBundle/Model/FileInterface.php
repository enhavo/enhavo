<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MediaBundle\Model;

use Enhavo\Bundle\MediaBundle\Content\ContentInterface;

interface FileInterface extends FileContentInterface
{
    public function getId();

    public ?string $token { get; set; }
    public ?string $mimeType { get; set; }
    public ?string $extension { get; set; }
    public ?int $order { get; set; }
    public function setFilename(string $filename);

    public function setBasename(string $basename);

    public function setParameter(string $key, mixed $value);

    public function getParameter(string $key): mixed;

    public function getParameters(): array;

    public function setParameters(array $parameters);

    public function isGarbage(): bool;

    public function setGarbage(bool $garbage, ?\DateTime $garbageTimestamp = null);

    public ?\DateTime $garbageTimestamp { get; set; }
    public function isImage(): bool;

    public ?ContentInterface $content { get; set; }
    public function getShortChecksum(): string;

    public ?string $checksum { get; set; }
    public ?\DateTime $garbageCheckedAt { get; set; }
}
