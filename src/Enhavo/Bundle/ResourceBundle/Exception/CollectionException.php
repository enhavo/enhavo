<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Exception;

class CollectionException extends \Exception
{
    public static function invalidContext(string $key, string $expected): self
    {
        return new self(sprintf('Context "%s" must be %s', $key, $expected));
    }
}
