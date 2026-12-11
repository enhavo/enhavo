## Add Action Model

The PHP action type only defines the data. What happens on a click is
defined by a model in the frontend. The model is chosen with the `model`
option, e.g. `OpenAction` or `DownloadAction`. If none of the existing
models fits, you can write your own.

In this example we create an action that copies the url of a product to the
clipboard.

### Create Model

Create a TypeScript class in your admin assets that extends
`AbstractAction`. All values from `createViewData` are set as properties on
the model, so `url` is already available. The `execute` method is called
when the user clicks the action.

```ts
// assets/admin/action/CopyUrlAction.ts

import {AbstractAction} from "@enhavo/app/action/model/AbstractAction";
import {FlashMessenger} from "@enhavo/app/flash-message/FlashMessenger";

export class CopyUrlAction extends AbstractAction
{
    public url: string;

    constructor(
        private readonly flashMessenger: FlashMessenger,
    ) {
        super();
    }

    execute(): void
    {
        navigator.clipboard.writeText(this.url).then(() => {
            this.flashMessenger.add('Url copied to clipboard');
        });
    }
}
```

### Register Model

Register the model as a service in the dependency injection container of
the admin and tag it with `enhavo_app.action`. The model name is the name of
the imported class, in this case `CopyUrlAction`.

```yaml
# assets/admin/container.di.yaml
services:
    action/CopyUrlAction:
        from: './action/CopyUrlAction'
        import: CopyUrlAction
        arguments:
            - '@enhavo/app/flash-message/FlashMessenger'
        tags:
            - { name: enhavo_app.action }
```

### Use Model

Now create an action type that uses this model. We use the `UrlActionType`
as parent, because it already generates the `url` from the `route` option.

```php
<?php
// src/Action/CopyUrlActionType.php

namespace App\Action;

use Enhavo\Bundle\AppBundle\Action\Type\UrlActionType;
use Enhavo\Bundle\ResourceBundle\Action\AbstractActionType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CopyUrlActionType extends AbstractActionType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'Copy url',
            'icon' => 'link',
            'model' => 'CopyUrlAction',
        ]);
    }

    public static function getParentType(): ?string
    {
        return UrlActionType::class;
    }

    public static function getName(): ?string
    {
        return 'copy_url';
    }
}
```

```yaml
# config/resources/product.yaml
enhavo_resource:
    inputs:
        app.product:
            actions:
                copy_url:
                    type: copy_url
                    route: app_product_show
                    route_parameters:
                        id: 'expr:resource.getId()'
                    enabled: 'expr:resource && resource.getId()'
```

Rebuild your assets with `yarn build` or restart `yarn admin:dev` to load the
new model.

### Custom Component

Actions are rendered with the vue component `action-action` by default. If
you want to change the look of a single action, create your own component in
`assets/admin/components`. All components in this directory are registered
automatically by their filename in kebab case, see
[Working with vue](/book/general/working-with-vue).

```vue
<!-- assets/admin/components/ActionCopyUrl.vue -->
<template>
    <div @click="data.execute()" class="action">
        <div class="action-icon">
            <i class="icon icon-link"></i>
        </div>
        <div class="label">{{ data.label }}</div>
        <div class="url">{{ data.url }}</div>
    </div>
</template>

<script setup lang="ts">
import {CopyUrlAction} from "../action/CopyUrlAction";

const props = defineProps<{
    data: CopyUrlAction,
}>()
</script>
```

Set the `component` option of your action type to use it.

```php
$resolver->setDefaults([
    'component' => 'action-copy-url',
    // ...
]);
```
