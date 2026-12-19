<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Mcp;

use Mcp\Schema\Request\CallToolRequest;
use Mcp\Server\RequestContext;
use Symfony\AI\Agent\Toolbox\ToolboxInterface;
use Symfony\AI\Platform\Result\ToolCall;

/**
 * Runs MCP tool calls with the toolbox. The arguments are taken from the whole request instead of method parameters,
 * because the parameters of the tools are only known at runtime.
 */
class ToolHandler
{
    public function __construct(
        private readonly ToolboxInterface $toolbox,
    ) {
    }

    public function handle(RequestContext $context): mixed
    {
        $request = $context->getRequest();
        if (!$request instanceof CallToolRequest) {
            throw new \LogicException(sprintf('Expected a "%s", got "%s".', CallToolRequest::class, get_debug_type($request)));
        }

        $toolCall = new ToolCall('mcp-'.bin2hex(random_bytes(8)), $request->name, $request->arguments);

        return $this->toolbox->execute($toolCall)->getResult();
    }
}
