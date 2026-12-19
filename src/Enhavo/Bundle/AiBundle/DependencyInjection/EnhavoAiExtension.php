<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\AiBundle\DependencyInjection;

use Enhavo\Bundle\AiBundle\Agent\AgentFactory;
use Enhavo\Bundle\ResourceBundle\DependencyInjection\PrependExtensionTrait;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;
use Symfony\Component\Yaml\Yaml;

class EnhavoAiExtension extends Extension implements PrependExtensionInterface
{
    use PrependExtensionTrait {
        prepend as private prependConfigFiles;
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);
        $container->setParameter('enhavo_ai.mcp.tool_groups', $config['mcp']['tool_groups']);
        $container->setParameter('enhavo_ai.mcp.tools', $config['mcp']['tools']);
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));

        $configFiles = [
            'services.yaml',
        ];

        foreach ($configFiles as $configFile) {
            $loader->load($configFile);
        }

        $this->configureAgents($config['agents'], $container);
    }

    /**
     * Passes the predefined agents to the agent factory, with a locator of the services they reference by id
     */
    private function configureAgents(array $agents, ContainerBuilder $container): void
    {
        $references = [];
        foreach ($agents as $agent) {
            foreach (['platform', 'toolbox'] as $key) {
                if (isset($agent[$key])) {
                    $references[$agent[$key]] = new Reference($agent[$key]);
                }
            }
        }

        $container->getDefinition(AgentFactory::class)
            ->setArgument('$agents', $agents)
            ->setArgument('$services', ServiceLocatorTagPass::register($container, $references));
    }

    public function prepend(ContainerBuilder $container): void
    {
        $this->prependConfigFiles($container);

        // the MCP server is only configured if the symfony/mcp-bundle is registered
        if ($container->hasExtension('mcp')) {
            $configs = Yaml::parse(file_get_contents(__DIR__.'/../Resources/config/app/mcp.yaml'));
            foreach ($configs as $name => $config) {
                $container->prependExtensionConfig($name, $config);
            }
        }
    }

    protected function prependFiles(): array
    {
        return [
            __DIR__.'/../Resources/config/app/config.yaml',
            __DIR__.'/../Resources/config/resources/session.yaml',
            __DIR__.'/../Resources/config/resources/message.yaml',
        ];
    }
}
