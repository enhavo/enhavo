## Add toolbar widget

The toolbar is the bar at the top of the admin. It has a `primary` area on the
left and a `secondary` area on the right, e.g. with the user menu. You
configure widgets in `config/packages/enhavo_app.yaml`.

Enhavo comes with the widget types `icon`, `quick_menu` and `new_window`. For
example, to add an icon that opens the website in a new tab:

```yaml
# config/packages/enhavo_app.yaml
enhavo_app:
    toolbar_widget:
        secondary:
            website:
                type: icon
                icon: language
                label: Website
                url: /
                target: _blank
```

The `target` can be `_frame` (open inside the admin), `_blank` or `_self`.

### Create Type

In this example we create a widget, that shows on which environment the
admin is running, so nobody mixes up the staging and the live system.

A toolbar widget type extends `AbstractToolbarWidgetType`. Pass everything the
frontend needs in `createViewData`.

```php
<?php
// src/Toolbar/EnvironmentToolbarWidgetType.php

namespace App\Toolbar;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\AppBundle\Toolbar\AbstractToolbarWidgetType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EnvironmentToolbarWidgetType extends AbstractToolbarWidgetType
{
    public function __construct(
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
    }

    public function createViewData(array $options, Data $data): void
    {
        $data->set('environment', $this->environment);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'component' => 'toolbar-widget-environment',
        ]);
    }

    public static function getName(): ?string
    {
        return 'environment';
    }
}
```

Toolbar widget types are not registered automatically, so add the tag
`enhavo_app.toolbar_widget` to the service.

```yaml
# config/services.yaml
services:
    App\Toolbar\EnvironmentToolbarWidgetType:
        tags:
            - { name: enhavo_app.toolbar_widget }
```

### Create Vue Component

The widget is rendered by the vue component from the `component` option. It
gets the widget data as `data` property. Create the component in
`assets/admin/components`, so it's registered automatically with the name
`toolbar-widget-environment`.

```vue
<!-- assets/admin/components/ToolbarWidgetEnvironment.vue -->
<template>
    <div class="toolbar-widget-environment">{{ data.environment }}</div>
</template>

<script setup lang="ts">
const props = defineProps<{
    data: {
        environment: string,
    }
}>()
</script>
```

The default model `BaseToolbarWidget` is enough, because the widget has no
logic. If you need one, create a class that extends `AbstractToolbarWidget`,
register it in `assets/admin/container.di.yaml` with the tag
`enhavo_app.toolbar_widget` and set the `model` option to its class name.

### Add To Configuration

```yaml
# config/packages/enhavo_app.yaml
enhavo_app:
    toolbar_widget:
        primary:
            environment:
                type: environment
```

All toolbar widgets have the options `permission` and `enabled`, to show the
widget only to some users.
