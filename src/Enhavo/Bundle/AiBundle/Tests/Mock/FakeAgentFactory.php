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

use Enhavo\Bundle\AiBundle\Agent\AgentFactory;
use Symfony\AI\Agent\AgentInterface;

/**
 * Agent factory double that returns the given agent and records each create call.
 */
class FakeAgentFactory extends AgentFactory
{
    /** @var array<int, array{name: ?string, options: array}> */
    public array $creates = [];

    public function __construct(
        private readonly AgentInterface $agent,
    ) {
        parent::__construct();
    }

    public function create(?string $name = null, array $options = []): AgentInterface
    {
        $this->creates[] = ['name' => $name, 'options' => $options];

        return $this->agent;
    }
}
