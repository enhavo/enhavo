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
class StringType extends Node
{
    use NullableTrait;

    public function __construct(
        array &$data,
              $parent,
    ) {
        parent::__construct($data, $parent);
        $this->data['type'] = 'string';
    }

    public function format(string $value): self
    {
        $this->data['format'] = $value;

        return $this;
    }

    public function const(string $value): self
    {
        $this->data['const'] = $value;

        return $this;
    }

    /**
     * Media type of the string content, e.g. text/html or application/octet-stream (binary) as of OpenAPI 3.1
     */
    public function contentMediaType(string $value): self
    {
        $this->data['contentMediaType'] = $value;

        return $this;
    }

    public function contentEncoding(string $value): self
    {
        $this->data['contentEncoding'] = $value;

        return $this;
    }

    public function enum(array $values): self
    {
        $this->data['enum'] = $this->normalizeEnum($values);

        return $this;
    }

    public function minLength(int $value): self
    {
        $this->data['minLength'] = $value;

        return $this;
    }

    public function maxLength(int $value): self
    {
        $this->data['maxLength'] = $value;

        return $this;
    }

    public function pattern(string $value): self
    {
        $this->data['pattern'] = $value;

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
