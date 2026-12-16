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

/**
 * Nullable as in OpenAPI 3.1+ (JSON schema): a type union with "null", and null as allowed enum value
 */
trait NullableTrait
{
    public function nullable(bool $value = true): self
    {
        $type = $this->getBaseType();
        $this->data['type'] = $value ? [$type, 'null'] : $type;

        if (isset($this->data['enum'])) {
            $this->data['enum'] = $this->normalizeEnum($this->data['enum']);
        }

        return $this;
    }

    private function isNullable(): bool
    {
        return is_array($this->data['type'] ?? null) && in_array('null', $this->data['type'], true);
    }

    private function getBaseType(): string
    {
        $type = $this->data['type'];
        if (is_array($type)) {
            return array_values(array_diff($type, ['null']))[0];
        }

        return $type;
    }

    private function normalizeEnum(array $values): array
    {
        $values = array_values(array_filter($values, fn ($value) => null !== $value));
        if ($this->isNullable()) {
            $values[] = null;
        }

        return $values;
    }
}
