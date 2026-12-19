<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tests\Mock;

/**
 * Tool class without required constructor arguments, for tool definitions that reference it.
 */
class ClockTool
{
    public function __construct(
        public string $time = '12:00',
    ) {
    }

    public function __invoke(): string
    {
        return $this->time;
    }

    public function add(int $a, int $b): int
    {
        return $a + $b;
    }

    public function times(): array
    {
        return ['morning' => '08:00', 'evening' => '20:00'];
    }
}
