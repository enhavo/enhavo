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

use Enhavo\Bundle\BlockBundle\Entity\AbstractBlock;
use Enhavo\Bundle\MediaBundle\Model\FileInterface;

/**
 * TextPicture
 */
class TextPictureBlock extends AbstractBlock
{
    public const LAYOUT_1_1 = 0;
    public const LAYOUT_1_2 = 1;
    public const LAYOUT_2_1 = 2;

    public ?string $text = null;
    public ?string $title = null;
    public bool $textLeft = false;
    public ?FileInterface $file = null;
    public bool $float = false;
    public ?string $caption = null;
    public ?int $layout = self::LAYOUT_1_1;
}
