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
 * IndexData
 */
class Filter
{
    /**
     * @var int
     */
    protected $id;

    /**
     * @var string
     */
    public $key;

    /**
     * @var string
     */
    public $value;

    /**
     * @var DataSet
     */
    public $dataSet;

    /**
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }
}
