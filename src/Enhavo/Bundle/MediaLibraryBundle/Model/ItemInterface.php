<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\MediaLibraryBundle\Model;

use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;
use Enhavo\Bundle\TaxonomyBundle\Model\TermInterface;

interface ItemInterface
{
    public function getId(): ?int;

    public FileInterface $file { get; set; }
    public ?string $contentType { get; set; }
    /** @return Collection<TermInterface> */
    public function getTags(): Collection;

    public function addTag(TermInterface $tag): void;

    public function removeTag(TermInterface $tag): void;

    /** @return Collection<LibraryFileInterface> */
    public function getUsedFiles(): Collection;

    public function addUsedFile(LibraryFileInterface $usedFile);

    public function removeUsedFile(LibraryFileInterface $usedFile);
}
