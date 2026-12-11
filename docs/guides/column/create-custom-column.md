## Create custom Column

Columns define what is shown in each row of a list in the admin. Enhavo comes
with columns for text, booleans, dates, media, positions and more. Have a
look at the [column reference](/reference/column/index).

In the [get started](/guides/get-started/index) guide we stored the price
of a product in cents. In this example we create a column that shows the
price formatted as currency.

### Create Column Type

A column type extends `AbstractColumnType`. It has two methods to pass data
to the frontend:

- `createColumnViewData` is called once for the column, e.g. to pass the label.
- `createResourceViewData` is called for every row and gets the resource.

We use the `TextColumnType` as parent. It reads the value from the
`property` and renders it as text. Our type is called after its parent, so we
can overwrite the value with a formatted one.

```php
<?php
// src/Column/PriceColumnType.php

namespace App\Column;

use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ResourceBundle\Column\AbstractColumnType;
use Enhavo\Bundle\ResourceBundle\Column\Type\TextColumnType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccess;

class PriceColumnType extends AbstractColumnType
{
    public function createResourceViewData(array $options, object $resource, Data $data): void
    {
        $cents = PropertyAccess::createPropertyAccessor()->getValue($resource, $options['property']);

        $formatter = new \NumberFormatter($options['locale'], \NumberFormatter::CURRENCY);
        $data->set('value', null === $cents ? null : $formatter->formatCurrency($cents / 100, $options['currency']));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'currency' => 'USD',
            'locale' => 'en_US',
        ]);
    }

    public static function getParentType(): ?string
    {
        return TextColumnType::class;
    }

    public static function getName(): ?string
    {
        return 'price';
    }
}
```

The type is registered automatically, because `autoconfigure` is enabled for
all classes in `src`. Now use it in your grid:

```yaml
# config/resources/product.yaml
enhavo_resource:
    grids:
        app.product:
            columns:
                price:
                    type: price
                    property: price
                    label: Price
                    width: 3
                    sortable: true
```

With `sortable: true` the user can sort the list by this column. The
sorting uses the `property` option.

### Own frontend component

A column is rendered by the vue component in the `component` option. The
`TextColumnType` uses `column-text`. To render the value differently, create
your own component in `assets/admin/components`. It gets the `column` with the
column data and `data` with the row data.

```vue
<!-- assets/admin/components/ColumnPrice.vue -->
<template>
    <div class="view-table-col-text" :class="{'is-free': data.value === null}">
        {{ data.value ?? 'free' }}
    </div>
</template>

<script setup lang="ts">
import {TextColumn, TextColumnData} from "@enhavo/app/column/model/TextColumn";

const props = defineProps<{
    column: TextColumn,
    data: TextColumnData,
}>()
</script>
```

The component is registered automatically with the name `column-price`, see
[Working with vue](/book/general/working-with-vue). Set it as default in
your column type:

```php
$resolver->setDefaults([
    'component' => 'column-price',
    // ...
]);
```

If you need your own frontend model as well, register it with the tag
`enhavo_app.column`, like described in the
[action guide](/guides/action/index#add-action-model).
