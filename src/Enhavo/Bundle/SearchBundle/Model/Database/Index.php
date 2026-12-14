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
class Index
{
    /**
     * @var int
     */
    protected $id;

    /**
     * @var string
     */
    public $word;

    /**
     * @var string
     */
    public $locale;

    /**
     * @var int
     */
    public $weight;

    /**
     * @var float
     */
    public $score = 0;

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
