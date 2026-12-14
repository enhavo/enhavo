<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\TaxonomyBundle\Model;

use Doctrine\Common\Collections\Collection;
use Enhavo\Bundle\TaxonomyBundle\Entity\Taxonomy;
use Enhavo\Bundle\TaxonomyBundle\Entity\Term;

interface TermInterface
{
    public ?string $name { get; set; }
    public ?string $text { get; set; }
    public ?string $slug { get; set; }
    public ?Taxonomy $taxonomy { get; set; }
    public ?int $position { get; set; }
    public ?Term $parent { get; set; }
    /** @return Term[] */
    public function getParents(): array;

    public function addChildren(TermInterface $child);

    public function removeChildren(TermInterface $child);

    /** @return Collection|TermInterface[] */
    public function getChildren(): Collection;

    public function getDescendants(): Collection;
}
