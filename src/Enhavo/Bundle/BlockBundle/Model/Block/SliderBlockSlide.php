<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\BlockBundle\Model\Block;

use Enhavo\Bundle\MediaBundle\Model\FileInterface;

class SliderBlockSlide
{
    private ?int $id;

    public ?string $title;

    public ?string $text;

    public ?string $url;

    public ?int $position;

    public ?FileInterface $image;

    public ?SliderBlock $slider;

    public function getId()
    {
        return $this->id;
    }
}
