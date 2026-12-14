<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ArticleBundle\Entity;

use Enhavo\Bundle\ArticleBundle\Model\ArticleInterface;
use Enhavo\Bundle\BlockBundle\Entity\AbstractBlock;

class ArticleTeaserBlock extends AbstractBlock
{
    public const LAYOUT_1_1 = 0;
    public const LAYOUT_1_2 = 1;
    public const LAYOUT_2_1 = 2;

    public ?ArticleInterface $article = null;

    public ?int $layout = self::LAYOUT_1_2;

    public ?bool $textLeft = false;
}
