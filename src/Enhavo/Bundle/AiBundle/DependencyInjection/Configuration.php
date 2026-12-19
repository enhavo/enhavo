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

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('enhavo_ai');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->arrayNode('agents')
                    ->info('Predefined agents, indexed by name. The options of a call override them, keys left out keep their defaults')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('platform')->info('Service id or name of the platform, null if only one platform exists')->end()
                            ->scalarNode('model')->info('Name of the model')->end()
                            ->booleanNode('tools')->info('Offer the enhavo tools')->end()
                            ->variableNode('tools_group')->info('Group or groups of enhavo tools to select, true for every group, null for tools without or with every group')->end()
                            ->variableNode('tools_custom')->info('Names of the allowed enhavo tools, null for all')->end()
                            ->booleanNode('symfony_tools')->info('Offer the Symfony AI tools')->end()
                            ->variableNode('symfony_tools_custom')->info('Names of the allowed Symfony AI tools, null for all')->end()
                            ->scalarNode('toolbox')->info('Service id of a toolbox; if set it is the only toolbox and all other tool options are ignored')->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('mcp')
                    ->addDefaultsIfNotSet()
                    ->info('Enhavo tools the MCP server offers')
                    ->children()
                        ->variableNode('tool_groups')->defaultNull()->info('Group or groups to select, true for every group, null for tools without or with every group')->end()
                        ->variableNode('tools')->defaultNull()->info('Names of the allowed tools, null for all')->end()
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
