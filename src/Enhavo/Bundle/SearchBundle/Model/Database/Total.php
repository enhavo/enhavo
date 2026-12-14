<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\SearchBundle\Model\Database;

/**
 * Total
 */
class Total
{
    /**
     * @var int
     */
    private $id;

    /**
     * @var string
     */
    public $word;

    /**
     * @var float
     */
    public $count;

    /**
     * Get id
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }
}
