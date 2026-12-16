<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\FrameworkBundle\Tool;

class Context
{
    private bool $stopped = false;
    private array $data = [];

    /**
     * Stops the execution, following types and extensions are not executed anymore
     */
    public function stop(): void
    {
        $this->stopped = true;
    }

    public function isStopped(): bool
    {
        return $this->stopped;
    }

    /**
     * Context data is shared between types and extensions but not part of the result
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return \array_key_exists($key, $this->data) ? $this->data[$key] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function has(string $key): bool
    {
        return \array_key_exists($key, $this->data);
    }

    public function getData(): array
    {
        return $this->data;
    }
}
