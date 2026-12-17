<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Tests\Tool\Type;

class ToolFoo
{
    public function __construct(
        public ?int $id = null,
        public ?string $title = null,
        public ?string $text = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
