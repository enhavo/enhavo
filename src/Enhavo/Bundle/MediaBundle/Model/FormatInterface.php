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

interface FormatInterface extends FileContentInterface
{
    public function getId(): ?int;

    public ?string $mimeType { get; set; }
    public ?string $extension { get; set; }
    public ?string $name { get; set; }
    public array $parameters { get; set; }
    public ?ContentInterface $content { get; set; }
    public ?FileInterface $file { get; set; }
    public ?\DateTime $lockAt { get; set; }
}
