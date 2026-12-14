<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\BlockBundle\Model\Column;

use Enhavo\Bundle\BlockBundle\Entity\AbstractBlock;

abstract class Column extends AbstractBlock
{
    public const WIDTH_FULL = 'full';
    public const WIDTH_CONTAINER = 'container';

    /**
     * @var string
     */
    public $width = self::WIDTH_CONTAINER;

    /**
     * @var string
     */
    public $style;
}
