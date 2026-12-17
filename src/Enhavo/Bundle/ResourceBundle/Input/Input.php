<?php

/*
 * This file is part of the enhavo package.
 *
 * (c) WE ARE INDEED GmbH
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Enhavo\Bundle\ResourceBundle\Input;

use Enhavo\Bundle\ResourceBundle\Action\Action;
use Enhavo\Bundle\ResourceBundle\Authorization\Permission;
use Enhavo\Bundle\ResourceBundle\DependencyInjection\Merge\ConfigMergeInterface;
use Enhavo\Bundle\ResourceBundle\Tab\Tab;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class Input extends AbstractInput implements ConfigMergeInterface
{
    /** @var Action[]|null */
    private ?array $actions = null;
    /** @var Tab[]|null */
    private ?array $tabs = null;
    private ?array $actionsSecondary = null;
    private ?object $resource = null;

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'actions' => [],
            'actions_arrangement' => null,
            'actions_secondary' => [],
            'tabs' => [],
            'form' => null,
            'form_options' => [],
            'factory_method' => 'createNew',
            'factory_arguments' => [],
            'repository_method' => 'find',
            'repository_arguments' => [
                'expr:request.attributes.get("id", 0)',
            ],
            'serialization_groups' => ['endpoint', 'endpoint.admin'],
            'validation_groups' => ['default'],
            'permission' => null,
        ]);

        $resolver->setRequired('resource');
    }

    public static function mergeConfigs($before, $current): array
    {
        $mergeKeys = [
            'actions',
            'actions_secondary',
        ];

        foreach ($current as $key => $value) {
            if (in_array($key, $mergeKeys)) {
                if (array_key_exists($key, $before) && is_array($before[$key])) {
                    $before[$key] = array_merge($before[$key], $value);
                } else {
                    $before[$key] = $value;
                }
            } else {
                $before[$key] = $value;
            }
        }

        return $before;
    }

    protected function getActions($resource = null): array
    {
        if (null !== $this->actions) {
            return $this->actions;
        }

        $this->actions = $this->createActions($this->options['actions'], $resource, $this->options['actions_arrangement']);

        return $this->actions;
    }

    /** @return Tab[] */
    protected function getTabs(): array
    {
        if (null !== $this->tabs) {
            return $this->tabs;
        }

        $this->tabs = $this->createTabs($this->options['tabs']);

        return $this->tabs;
    }

    protected function getActionsSecondary($resource = null): array
    {
        if (null !== $this->actionsSecondary) {
            return $this->actionsSecondary;
        }

        $this->actionsSecondary = $this->createActions($this->options['actions_secondary'], $resource);

        return $this->actionsSecondary;
    }

    protected function getActionViewData(?object $resource = null): array
    {
        $data = [];
        foreach ($this->getActions($resource) as $action) {
            $data[] = $action->createViewData($resource);
        }

        return $data;
    }

    protected function getActionsSecondaryViewData(?object $resource = null): array
    {
        $data = [];
        foreach ($this->getActionsSecondary($resource) as $action) {
            $data[] = $action->createViewData($resource);
        }

        return $data;
    }

    public function getResourceName(): string
    {
        return $this->options['resource'];
    }

    public function getPermission(string $action): mixed
    {
        if ($this->options['permission']) {
            return $this->evaluate($this->options['permission'], [
                'action' => $action,
                'input' => $this,
            ]);
        }
        return new Permission($this->getResourceName(), $action);
    }

    public function getResource(array $context = []): ?object
    {
        if (null !== $this->resource) {
            return $this->resource;
        }
        $callable = [$this->getRepository($this->getResourceName()), $this->options['repository_method']];
        $arguments = $this->evaluateArray($this->options['repository_arguments'], [
            'request' => $this->getRequest(),
            'context' => $context,
        ]);
        $this->resource = call_user_func_array($callable, $arguments);

        return $this->resource;
    }

    public function setResource(?object $resource): void
    {
        $this->resource = $resource;
    }

    public function createResource(array $context = []): object
    {
        $callable = [$this->getFactory($this->getResourceName()), $this->options['factory_method']];
        $arguments = $this->evaluateArray($this->options['factory_arguments'], [
            'request' => $this->getRequest(),
            'context' => $context,
        ]);

        return call_user_func_array($callable, $arguments);
    }

    protected function getTabsViewData(): array
    {
        $data = [];
        foreach ($this->getTabs() as $key => $tab) {
            $data[$key] = $tab->createViewData($this);
        }

        return $data;
    }

    protected function getMetadataViewData(?object $resource): array
    {
        return [
            'label' => $resource ? $this->getResourceManager()->getLabel($resource) : null
        ];
    }

    /**
     * Context "fields" restricts the view data to these keys, e.g. ['resource'] only serializes the resource
     */
    public function getViewData(?object $resource = null, array $context = []): array
    {
        $fields = [
            'actions' => fn () => $this->getActionViewData($resource),
            'actionsSecondary' => fn () => $this->getActionsSecondaryViewData($resource),
            'tabs' => fn () => $this->getTabsViewData(),
            'resource' => fn () => $resource && $resource->getId() ? $this->normalize($resource, null, ['groups' => $this->options['serialization_groups']]) : null,
            'metadata' => fn () => $this->getMetadataViewData($resource),
        ];

        if (isset($context['fields'])) {
            $fields = array_intersect_key($fields, array_flip($context['fields']));
        }

        return array_map(fn (callable $field) => $field(), $fields);
    }

    public function createForm(mixed $data = null, array $context = []): ?FormInterface
    {
        if ($this->options['form']) {
            $options = [
                'validation_groups' => $this->options['validation_groups'],
            ];

            return $this->container->get('form.factory')->createNamed('data', $this->options['form'], $data, array_merge($options, $this->options['form_options'], $context['form_options'] ?? []));
        }

        return null;
    }
}
