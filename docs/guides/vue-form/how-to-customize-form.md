## How to customize form

The forms in the admin are Symfony forms, but they are rendered with vue.
Each field has a `component`, which is the name of the vue component that
renders the widget, e.g. `form-simple` for a `TextType`. Read
[how it works](/book/bundles/vue-form-bundle/index) for the details.

### Change the component of a field

Every form type has the option `component`, so you can change the component
of a single field directly in your form type.

```php
$builder->add('color', TextType::class, [
    'label' => 'Color',
    'component' => 'form-color',
]);
```

Create the component in `assets/admin/components`, so it's registered
automatically with the name `form-color`. It gets the `form` property with
the field data. Bind the value to `form.value` and call `dispatchChange`, so
the admin knows that the form was changed.

```vue
<!-- assets/admin/components/FormColor.vue -->
<template>
    <input
        type="color"
        :id="form.id"
        :name="form.fullName"
        v-model="form.value"
        :ref="(el) => form.setElement(el as HTMLElement)"
        @change="form.dispatchChange()"
    />
</template>

<script setup lang="ts">
import {Form} from "@enhavo/vue-form/model/Form"

const props = defineProps<{
    form: Form
}>()
</script>
```

Besides `component`, you can change the `row_component`, which renders the
label, errors and help text around the widget.

### Use visitors

If you want to change many fields at once, e.g. all fields of a form type,
use a visitor. A visitor is called for every field of a form. `supports`
decides if the visitor should be applied and `apply` changes the field.

```ts
// assets/admin/form/ColorFormVisitor.ts
import {AbstractFormVisitor} from "@enhavo/vue-form/form/FormVisitor";
import {Form} from "@enhavo/vue-form/model/Form";

export class ColorFormVisitor extends AbstractFormVisitor
{
    supports(form: Form): boolean
    {
        return form.name === 'color' && form.component === 'form-simple';
    }

    apply(form: Form): Form|void
    {
        form.component = 'form-color';
    }
}
```

Register the visitor in the dependency injection container of the admin
with the tag `enhavo_app.admin.form_visitor`. It is then applied to all forms
in the admin.

```yaml
# assets/admin/container.di.yaml
services:
    form/ColorFormVisitor:
        from: './form/ColorFormVisitor'
        import: ColorFormVisitor
        tags:
            - { name: enhavo_app.admin.form_visitor }
```

For simple cases, you can use the `FormComponentVisitor`, which replaces a
component by another.

```ts
import {FormComponentVisitor} from "@enhavo/vue-form/form/FormVisitor";

new FormComponentVisitor('form-simple', 'form-custom-simple');
```

### Further Reading

* [Vue Form Bundle](/book/bundles/vue-form-bundle/index)
* [Vue Form Reference](/reference/vue-form/index)
* [Working with vue](/book/general/working-with-vue)
