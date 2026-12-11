## Overwrite component

The admin is built with vue components, which are registered globally by
their name. If you register a component with the same name, it replaces the
original one everywhere.

For example, to change how the text column is rendered, create a component
with the name `column-text` in `assets/admin/components`:

```vue
<!-- assets/admin/components/ColumnText.vue -->
<template>
    <div class="view-table-col-text">
        <strong>{{ data.value }}</strong>
    </div>
</template>

<script setup lang="ts">
import {TextColumn, TextColumnData} from "@enhavo/app/column/model/TextColumn";

const props = defineProps<{
    data: TextColumnData,
    column: TextColumn,
}>()
</script>
```

To find the name of a component, look into the `services` directory of the
enhavo packages in `node_modules/@enhavo`, e.g.
`@enhavo/app/services/admin/components.yaml`. Read more in
[Working with vue](/book/general/working-with-vue).

::: warning
If you overwrite a component, you have to keep it up to date with changes of
the original component when you update enhavo.
:::
