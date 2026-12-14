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

use Enhavo\Bundle\RoutingBundle\Model\RouteInterface;

/**
 * TranslationRoute
 */
class TranslationRoute
{
    /**
     * @var int
     */
    private $id;

    /**
     * @var string
     */
    public $locale;

    public ?RouteInterface $route = null;

    public ?string $property = null;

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
