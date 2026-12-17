<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\DependencyInjection;

use Enhavo\Bundle\ResourceBundle\DependencyInjection\Merge\GridConfigurationMerger;
use Enhavo\Bundle\ResourceBundle\DependencyInjection\Merge\InputConfigurationMerger;
use Enhavo\Bundle\ResourceBundle\DependencyInjection\Merge\ResourceMerger;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

class EnhavoResourceExtension extends Extension implements PrependExtensionInterface
{
    use PrependExtensionTrait;

    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();

        $gridConfigurationMerger = new GridConfigurationMerger();
        $configs = $gridConfigurationMerger->performMerge($configs);

        $inputConfigurationMerger = new InputConfigurationMerger();
        $configs = $inputConfigurationMerger->performMerge($configs);

        $resourceMerger = new ResourceMerger();
        $configs = $resourceMerger->performMerge($configs);

        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('enhavo_resource.grids', $config['grids']);
        $container->setParameter('enhavo_resource.inputs', $config['inputs']);
        $container->setParameter('enhavo_resource.duplicate', $config['duplicate']);
        $container->setParameter('enhavo_resource.resources', $config['resources']);
        $container->setParameter('enhavo_resource.delete.handler', $config['delete']['handler']);
        $container->setParameter('enhavo_resource.form.normalizer', $config['form']['normalizer']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));

        $loader->load('services/action.yaml');
        $loader->load('services/batch.yaml');
        $loader->load('services/column.yaml');
        $loader->load('services/endpoint.yaml');
        $loader->load('services/duplicate.yaml');
        $loader->load('services/filter.yaml');
        $loader->load('services/grid.yaml');
        $loader->load('services/services.yaml');
        $loader->load('services/collection.yaml');
        $loader->load('services/input.yaml');
        $loader->load('services/tab.yaml');
        $loader->load('services/tool.yaml');
    }

    protected function prependFiles(): array
    {
        return [
            __DIR__.'/../Resources/config/app/config.yaml',
        ];
    }
}
