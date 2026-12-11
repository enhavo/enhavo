## Add dashboard widget

The dashboard is the start page of the admin. It shows widgets, which you
configure under `enhavo_dashboard.widgets`. Enhavo comes with a `number`
widget, which shows the result of a repository method.

```yaml
# config/packages/enhavo_dashboard.yaml
enhavo_dashboard:
    widgets:
        product_number:
            type: number
            label: Products
            repository: app.product
            repository_method: findAll
```

The `repository` is the name of a resource or the id of a public service. If
the result of the method is an array or countable, the number of items is
shown.

In this example we build our own widget, that shows the titles of the latest
products.

### Create Type

A widget type extends `AbstractDashboardWidgetType`. Pass everything the
frontend needs in `createViewData`.

```php
<?php
// src/Dashboard/LatestProductsWidgetType.php

namespace App\Dashboard;

use App\Repository\ProductRepository;
use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\DashboardBundle\Dashboard\AbstractDashboardWidgetType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LatestProductsWidgetType extends AbstractDashboardWidgetType
{
    public function __construct(
        private readonly ProductRepository $repository,
    ) {
    }

    public function createViewData(array $options, Data $data): void
    {
        $products = $this->repository->findBy([], ['id' => 'DESC'], $options['limit']);

        $data->set('label', $options['label']);
        $data->set('titles', array_map(fn ($product) => $product->getTitle(), $products));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'Latest products',
            'limit' => 5,
            'component' => 'dashboard-widget-latest-products',
        ]);
    }

    public static function getName(): ?string
    {
        return 'latest_products';
    }
}
```

Widget types are not registered automatically, so add the tag
`enhavo_dashboard.widget` to the service.

```yaml
# config/services.yaml
services:
    App\Dashboard\LatestProductsWidgetType:
        tags:
            - { name: enhavo_dashboard.widget }
```

### Create Vue Component

The widget is rendered by the vue component from the `component` option. It
gets the widget data as `widget` property. Create the component in
`assets/admin/components`, so it's registered automatically with the name
`dashboard-widget-latest-products`.

```vue
<!-- assets/admin/components/DashboardWidgetLatestProducts.vue -->
<template>
    <div class="dashboard-widget" :class="'width-' + widget.width">
        <div class="widget-content">
            <div class="label">{{ widget.label }}</div>
            <ul>
                <li v-for="title in widget.titles">{{ title }}</li>
            </ul>
        </div>
    </div>
</template>

<script setup lang="ts">
const props = defineProps<{
    widget: {
        width: number,
        label: string,
        titles: string[],
    }
}>()
</script>
```

All values from `createViewData` are set on the widget model. The default
model `BaseDashboardWidget` is enough here, because our widget doesn't need
any logic in the frontend. If you need one, create a class that extends
`AbstractDashboardWidget`, register it in `assets/admin/container.di.yaml`
with the tag `enhavo_dashboard.widget` and set the `model` option to its
class name.

### Add To Configuration

Finally add the widget to the dashboard:

```yaml
# config/packages/enhavo_dashboard.yaml
enhavo_dashboard:
    widgets:
        latest_products:
            type: latest_products
            limit: 10
            width: 6
```

All widgets share these options:

| Option       | Description                                          |
|--------------|------------------------------------------------------|
| `width`      | Width of the widget in a 12 column layout, default `4` |
| `permission` | Role that is needed to see the widget                |
| `enabled`    | Set to `false` to hide the widget                    |
