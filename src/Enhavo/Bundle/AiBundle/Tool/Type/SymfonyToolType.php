<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Tool\Type;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\FrameworkBundle\Tool\AbstractToolType;
use Enhavo\Bundle\FrameworkBundle\Tool\Context;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolDefinition;
use Psr\Container\ContainerInterface;
use Symfony\AI\Agent\Toolbox\Exception\ToolNotFoundException;
use Symfony\AI\Agent\Toolbox\ToolCallArgumentResolver;
use Symfony\AI\Agent\Toolbox\ToolCallArgumentResolverInterface;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Tool\Tool as SymfonyTool;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Wraps a Symfony AI tool definition as enhavo tool.
 *
 * The tool runs the referenced method on the service with the id of the referenced class, or else on a new instance
 * of that class. A result that is not an array is returned under the key "result".
 */
class SymfonyToolType extends AbstractToolType
{
    /** @var array<class-string, object> */
    private array $executables = [];

    /**
     * @param ContainerInterface $instances services that run the tools, indexed by id
     */
    public function __construct(
        private readonly ContainerInterface $instances = new ServiceLocator([]),
        private readonly ToolCallArgumentResolverInterface $argumentResolver = new ToolCallArgumentResolver(),
    ) {
    }

    public function describe($options, ToolDefinition $definition): void
    {
        /** @var SymfonyTool $tool */
        $tool = $options['tool'];
        $parameters = $tool->getParameters() ?? [];

        $definition->description = $options['description'] ?? $tool->getDescription();
        $definition->properties = (array) ($parameters['properties'] ?? []);
        $definition->required = $parameters['required'] ?? [];
        $definition->definitions = $parameters['$defs'] ?? [];
    }

    public function execute($options, array $arguments, Data $data, Context $context): void
    {
        /** @var SymfonyTool $tool */
        $tool = $options['tool'];

        $executable = $this->getExecutable($tool);
        $arguments = $this->argumentResolver->resolveArguments($tool, new ToolCall('', $tool->getName(), $arguments));
        $result = $executable->{$tool->getReference()->getMethod()}(...$arguments);

        if (is_array($result)) {
            $data->add($result);
        } else {
            $data->set('result', $result);
        }
    }

    private function getExecutable(SymfonyTool $tool): object
    {
        $reference = $tool->getReference();
        $class = $reference->getClass();

        if (isset($this->executables[$class])) {
            return $this->executables[$class];
        }

        if ($this->instances->has($class)) {
            return $this->executables[$class] = $this->instances->get($class);
        }

        if (class_exists($class)) {
            $reflection = new \ReflectionClass($class);
            if ($reflection->isInstantiable() && 0 === ($reflection->getConstructor()?->getNumberOfRequiredParameters() ?? 0)) {
                return $this->executables[$class] = new $class();
            }
        }

        throw ToolNotFoundException::notFoundForReference($reference);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('tool');
        $resolver->setAllowedTypes('tool', SymfonyTool::class);
    }

    public static function getName(): ?string
    {
        return 'symfony';
    }
}
