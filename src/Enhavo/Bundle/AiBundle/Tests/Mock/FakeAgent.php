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

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Execution\Execution;
use Symfony\AI\Agent\Execution\Update\Result;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\ResultInterface;

/**
 * Agent double that returns the given results in order and records each call.
 */
class FakeAgent implements AgentInterface
{
    /** @var array<int, array{input: string|MessageBag|UserMessage, options: array}> */
    public array $calls = [];

    /** @var ResultInterface[] */
    private array $results;

    public function __construct(ResultInterface ...$results)
    {
        $this->results = $results;
    }

    public function call(string|MessageBag|UserMessage $input, array $options = []): Execution
    {
        // the bag is passed by reference in the real agent, keep a copy of its state at call time
        $this->calls[] = ['input' => $input instanceof MessageBag ? clone $input : $input, 'options' => $options];
        $result = array_shift($this->results);

        return new Execution(static function () use ($result): \Generator {
            yield new Result($result);
        });
    }

    public function getName(): string
    {
        return 'fake';
    }
}
