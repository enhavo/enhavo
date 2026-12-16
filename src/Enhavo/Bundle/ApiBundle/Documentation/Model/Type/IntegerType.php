<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ApiBundle\Documentation\Model\Type;

use Enhavo\Bundle\ApiBundle\Documentation\Model\Node;
use Enhavo\Bundle\ApiBundle\Documentation\Model\Schema;

/**
 * @method ObjectType|Schema end()
 */
class IntegerType extends Node
{
    use NullableTrait;

    public function __construct(
        array &$data,
              $parent,
    ) {
        parent::__construct($data, $parent);
        $this->data['type'] = 'integer';
    }

    public function format(string $value): self
    {
        $this->data['format'] = $value;

        return $this;
    }

    public function minimum(int $value): self
    {
        $this->data['minimum'] = $value;

        return $this;
    }

    public function maximum(int $value): self
    {
        $this->data['maximum'] = $value;

        return $this;
    }

    public function enum(array $values): self
    {
        $this->data['enum'] = $this->normalizeEnum($values);

        return $this;
    }

    public function description(string $value): self
    {
        $this->data['description'] = $value;

        return $this;
    }

    public function example($value): self
    {
        $this->data['examples'] = [$value];

        return $this;
    }
}
