## Create Action

Actions are the buttons in the admin, e.g. *Create* above a list or *Save*
and *Delete* in the edit view. You add them to a grid or an input under
`actions`. Enhavo comes with a lot of action types, have a look at the
[action reference](/reference/action/index) to see all of them.

```yaml
# config/resources/product.yaml
enhavo_resource:
    inputs:
        app.product:
            actions:
                download:
                    type: download
                    label: Download PDF
                    route: app_product_pdf
                    route_parameters:
                        id: 'expr:resource.getId()'
                    enabled: 'expr:resource && resource.getId()'
```

### Create Action Type

If you need the same action in many places, or the configuration gets too
long, create your own action type. An action type is a class that extends
`AbstractActionType`. With `getParentType` you can inherit everything from an
existing type and only change what you need.

In this example we create an action that opens the product on the website
in a new browser tab. We use the `OpenActionType` as parent, which already
knows how to generate a url and open it.

```php
<?php
// src/Action/WebsiteActionType.php

namespace App\Action;

use Enhavo\Bundle\AppBundle\Action\Type\OpenActionType;
use Enhavo\Bundle\ResourceBundle\Action\AbstractActionType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class WebsiteActionType extends AbstractActionType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'Show on website',
            'icon' => 'open_in_new',
            'target' => '_blank',
            'route' => 'app_product_show',
            'route_parameters' => [
                'id' => 'expr:resource.getId()',
            ],
            'enabled' => 'expr:resource && resource.getId()',
        ]);
    }

    public static function getParentType(): ?string
    {
        return OpenActionType::class;
    }

    public static function getName(): ?string
    {
        return 'website';
    }
}
```

The name returned by `getName` is the type you use in the configuration.
Because the skeleton enables `autoconfigure` for all classes in `src`, the
type is registered automatically. You don't need any service configuration.

```yaml
# config/resources/product.yaml
enhavo_resource:
    inputs:
        app.product:
            actions:
                website:
                    type: website
```

Options that start with `expr:` are evaluated with the
[expression language](/book/bundles/resource-bundle/expression-language).
The variable `resource` contains the current resource, which is `null` in a
grid or on the create view.

### Pass data to the frontend

The action is rendered by the admin frontend. Everything the frontend needs
must be passed in `createViewData`. The parent types already pass the
`label`, `icon`, `url` etc. Your type is called after its parents, so you can
add your own values or overwrite existing ones.

```php
use Enhavo\Bundle\ApiBundle\Data\Data;

class WebsiteActionType extends AbstractActionType
{
    public function createViewData(array $options, Data $data, ?object $resource = null): void
    {
        $data->set('label', sprintf('Show "%s"', $resource?->getTitle()));
    }

    // ...
}
```

Other methods you can override are `getPermission`, `isEnabled` and
`getLabel`. They get the options and the resource, so you can decide
dynamically if a user is allowed to see the action.
