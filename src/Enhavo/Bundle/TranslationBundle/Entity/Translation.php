<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\TranslationBundle\Entity;

/**
 * Translation
 */
class Translation
{
    /**
     * @var int
     */
    private $id;

    /**
     * @var string
     */
    public $class;

    /**
     * @var int
     */
    public $refId;

    /**
     * @var string
     */
    public $locale;

    /**
     * @var string
     */
    public $translation;

    /**
     * @var string
     */
    public $property;

    public $object;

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
