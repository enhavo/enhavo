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

use Enhavo\Bundle\AiBundle\Tool\CurrentToolbox;
use Psr\Container\ContainerInterface;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Toolbox\FaultTolerantToolbox;
use Symfony\AI\Agent\Toolbox\ToolboxInterface;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Result\ResultInterface;

class AiManager
{
    public function __construct(
        private readonly ContainerInterface $agents,
        private readonly ?ContainerInterface $toolboxes = null,
        private readonly CurrentToolbox $currentToolbox = new CurrentToolbox(),
    ) {
    }

    /**
     * Calls the agent and waits for its result. The tools of $toolbox are offered to the agent for this call only,
     * next to the tools configured for it.
     */
    public function call(string $name, MessageBag $messages, ?ToolboxInterface $toolbox = null, array $options = []): ResultInterface
    {
        $agent = $this->getAgent($name);

        $previous = $this->currentToolbox->toolbox;
        // a failing tool is reported to the model ("An error occurred while executing tool ...") instead of
        // failing the whole call; the TypeToolbox still logs it and dispatches ToolCallFailed
        $this->currentToolbox->toolbox = null !== $toolbox ? new FaultTolerantToolbox($toolbox) : null;
        try {
            // the execution is lazy and runs the tool calls while the result is read, so read it inside
            return $agent->call($messages, $options)->getResult();
        } finally {
            $this->currentToolbox->toolbox = $previous;
        }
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
