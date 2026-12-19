<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\Agent;

use Enhavo\Bundle\AiBundle\Tool\Type\SymfonyToolType;
use Enhavo\Bundle\AiBundle\Tool\TypeToolbox;
use Enhavo\Bundle\FrameworkBundle\Tool\Tool;
use Enhavo\Bundle\FrameworkBundle\Tool\ToolManager;
use Enhavo\Component\Type\FactoryInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\AI\Agent\Agent;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Toolbox\FaultTolerantToolbox;
use Symfony\AI\Agent\Toolbox\ToolboxInterface;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\AI\Platform\Tool\Tool as SymfonyTool;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;

/**
 * Creates agents, either from a predefined agent picked by name, whose options the given options override, or from
 * the given options only. Options:
 *
 *  - platform: the platform or its name, null if only one platform exists
 *  - model: name of the model (required)
 *  - tools: whether to offer the enhavo tools that are enabled and granted to the current user; tools_group selects
 *    them by group, tools_custom by name
 *  - symfony_tools: whether to offer the Symfony AI tools; symfony_tools_custom names the allowed ones, null for all
 *  - tools_additional: further enhavo tools
 *  - toolbox: a toolbox or its service id; if set, it is the only toolbox and all other tool options are ignored
 *
 * All tools are offered in one toolbox, so their names must be unique.
 */
class AgentFactory
{
    /**
     * @param array<string, array<string, mixed>> $agents         options of the predefined agents, indexed by agent name
     * @param ContainerInterface                  $services       services the predefined agents reference by id
     * @param ServiceProviderInterface            $platforms      platforms, indexed by name
     * @param FactoryInterface|null               $toolFactory    creates the enhavo tools that wrap the Symfony AI tools
     * @param ToolboxInterface|null               $symfonyToolbox the Symfony AI tools
     */
    public function __construct(
        private readonly array $agents = [],
        private readonly ContainerInterface $services = new ServiceLocator([]),
        private readonly ServiceProviderInterface $platforms = new ServiceLocator([]),
        private readonly ?ToolManager $toolManager = null,
        private readonly ?FactoryInterface $toolFactory = null,
        private readonly ?ToolboxInterface $symfonyToolbox = null,
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if no agent with that name is configured or a service id is unknown
     */
    public function create(?string $name = null, array $options = []): AgentInterface
    {
        $options = $this->resolveOptions($name, $options);
        $toolbox = $this->buildToolbox($options);

        return new Agent(
            $this->getPlatform($options['platform']),
            $options['model'],
            name: $name ?? 'agent',
            // a failing tool is reported to the model instead of failing the whole call
            toolbox: null !== $toolbox ? new FaultTolerantToolbox($toolbox) : null,
            eventDispatcher: $this->eventDispatcher,
        );
    }

    public function hasAgent(string $name): bool
    {
        return isset($this->agents[$name]);
    }

    private function resolveOptions(?string $name, array $options): array
    {
        if (null !== $name && !$this->hasAgent($name)) {
            throw new \InvalidArgumentException(sprintf('AI agent "%s" does not exist. Configured agents: "%s"', $name, implode('", "', array_keys($this->agents))));
        }

        $resolver = new OptionsResolver();
        $this->configureOptions($resolver);

        return $resolver->resolve(array_replace(null !== $name ? $this->agents[$name] : [], $options));
    }

    private function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'platform' => null,
            'tools' => false,
            'tools_group' => null,
            'tools_custom' => null,
            'symfony_tools' => false,
            'symfony_tools_custom' => null,
            'tools_additional' => [],
            'toolbox' => null,
        ]);
        $resolver->setRequired('model');

        $resolver->setAllowedTypes('platform', ['null', 'string', PlatformInterface::class]);
        $resolver->setAllowedTypes('model', 'string');
        $resolver->setAllowedTypes('tools', 'bool');
        $resolver->setAllowedTypes('tools_group', ['null', 'string', 'string[]', 'bool']);
        $resolver->setAllowedTypes('tools_custom', ['null', 'string[]']);
        $resolver->setAllowedTypes('symfony_tools', 'bool');
        $resolver->setAllowedTypes('symfony_tools_custom', ['null', 'string[]']);
        $resolver->setAllowedTypes('tools_additional', Tool::class.'[]');
        $resolver->setAllowedTypes('toolbox', ['null', 'string', ToolboxInterface::class]);
    }

    private function buildToolbox(array $options): ?ToolboxInterface
    {
        if (null !== $options['toolbox']) {
            return is_string($options['toolbox'])
                ? $this->getService($options['toolbox'], ToolboxInterface::class)
                : $options['toolbox'];
        }

        $tools = [];

        if ($options['tools']) {
            if (null === $this->toolManager) {
                throw new \LogicException('The option "tools" needs the ToolManager.');
            }
            $tools = $this->addTools($tools, $this->toolManager->getTools($options['tools_group'], $options['tools_custom']));
        }

        if ($options['symfony_tools']) {
            $tools = $this->addTools($tools, $this->getSymfonyTools($options['symfony_tools_custom']));
        }

        $tools = $this->addTools($tools, $options['tools_additional']);

        return [] !== $tools ? new TypeToolbox($tools, $this->logger, $this->eventDispatcher) : null;
    }

    /**
     * @param Tool[] $tools indexed by name
     * @param Tool[] $add
     *
     * @throws \LogicException if a tool with the same name was already added
     *
     * @return Tool[] indexed by name
     */
    private function addTools(array $tools, array $add): array
    {
        foreach ($add as $tool) {
            $name = (string) $tool->getName();
            if (isset($tools[$name])) {
                throw new \LogicException(sprintf('The agent has two tools with the name "%s", tool names must be unique.', $name));
            }
            $tools[$name] = $tool;
        }

        return $tools;
    }

    /**
     * The Symfony AI tools, wrapped as enhavo tools
     *
     * @param string[]|null $names names of the allowed tools, null for all
     *
     * @throws \InvalidArgumentException if a name is not a tool of Symfony AI
     *
     * @return Tool[] indexed by name
     */
    private function getSymfonyTools(?array $names): array
    {
        if (null === $this->symfonyToolbox || null === $this->toolFactory) {
            throw new \LogicException('The option "symfony_tools" needs the toolbox of Symfony AI and the factory of enhavo tools.');
        }

        $tools = [];
        foreach ($this->symfonyToolbox->getTools() as $tool) {
            $tools[$tool->getName()] = $tool;
        }

        if (null !== $names) {
            $unknown = array_diff($names, array_keys($tools));
            if ([] !== $unknown) {
                throw new \InvalidArgumentException(sprintf('Tool "%s" does not exist. Available tools: "%s"', implode('", "', $unknown), implode('", "', array_keys($tools))));
            }
            $tools = array_intersect_key($tools, array_flip($names));
        }

        return array_map(fn (SymfonyTool $tool) => $this->toolFactory->create(['type' => SymfonyToolType::class, 'tool' => $tool], $tool->getName()), $tools);
    }

    private function getPlatform(PlatformInterface|string|null $platform): PlatformInterface
    {
        if ($platform instanceof PlatformInterface) {
            return $platform;
        }

        if (null === $platform) {
            $ids = array_keys($this->platforms->getProvidedServices());
            if (1 !== count($ids)) {
                throw new \LogicException(sprintf('No platform given and %d platforms configured, set the option "platform" to one of "%s".', count($ids), implode('", "', $ids)));
            }
            $platform = $ids[0];
        }

        // a platform can be given by its service id or by its name, which is the service id without the prefix
        $name = str_starts_with($platform, 'ai.platform.') ? substr($platform, strlen('ai.platform.')) : $platform;
        if (!$this->services->has($platform) && $this->platforms->has($name)) {
            $platform = $name;
        }

        return $this->getService($platform, PlatformInterface::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function getService(string $id, string $class): object
    {
        $service = match (true) {
            $this->services->has($id) => $this->services->get($id),
            $this->platforms->has($id) => $this->platforms->get($id),
            default => throw new \InvalidArgumentException(sprintf('Service "%s" is not available for agents, only services referenced in enhavo_ai.agents and platforms are.', $id)),
        };

        if (!$service instanceof $class) {
            throw new \InvalidArgumentException(sprintf('Service "%s" must be a "%s", got "%s".', $id, $class, get_debug_type($service)));
        }

        return $service;
    }
}
