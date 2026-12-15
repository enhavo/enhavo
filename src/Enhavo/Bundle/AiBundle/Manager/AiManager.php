<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Manager;

use Psr\Container\ContainerInterface;
use Symfony\AI\Agent\AgentInterface;

class AiManager
{
    public function __construct(
        private readonly ContainerInterface $agents,
        private readonly ?ContainerInterface $toolboxes = null,
    ) {
    }

    public function hasAgent(string $name = 'default'): bool
    {
        return $this->agents->has($name);
    }

    public function getAgent(string $name): AgentInterface
    {
        if (!$this->hasAgent($name)) {
            throw new \InvalidArgumentException(sprintf('AI agent "%s" does not exist.', $name));
        }

        return $this->agents->get($name);
    }

    /**
     * Whether the agent runs tools on the server (configured with `tools` in the ai config).
     */
    public function hasToolbox(string $name): bool
    {
        return null !== $this->toolboxes && $this->toolboxes->has($name);
    }
}
