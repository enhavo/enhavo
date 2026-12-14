<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\SettingBundle\Entity;

use Enhavo\Bundle\SettingBundle\Model\ValueAccessInterface;

class Setting
{
    /** @var int|null */
    private $id;

    public ?string $label = null;

    public ?string $translationDomain = null;

    public ?string $group = null;

    public ?string $key = null;

    /** @var ValueAccessInterface|null */
    public ?object $value = null;

    public ?int $valueId = null;

    public ?string $valueClass = null;

    public ?int $position = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __clone()
    {
        $this->id = null;
    }
}
