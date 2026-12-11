## Add generator

If the existing generators don't fit, write your own. A generator extends
`AbstractGenerator` and changes the resource in `generate`.

In this example, the url of a product contains its category, e.g.
`/shoes/running-shoe-x`.

```php
<?php
// src/Routing/CategoryPrefixGenerator.php

namespace App\Routing;

use Enhavo\Bundle\RoutingBundle\AutoGenerator\AbstractGenerator;
use Enhavo\Bundle\RoutingBundle\Slugifier\Slugifier;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CategoryPrefixGenerator extends AbstractGenerator
{
    public function generate($resource, $options = [])
    {
        $route = $resource->getRoute();
        if ($route->getStaticPrefix() && !$options['overwrite']) {
            return;
        }

        $route->setStaticPrefix(sprintf('/%s/%s',
            Slugifier::slugify($resource->getCategory()->getName()),
            Slugifier::slugify($resource->getTitle()),
        ));
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'overwrite' => false,
        ]);
    }

    public function getType()
    {
        return 'category_prefix';
    }
}
```

Register the generator with the tag `enhavo_route.generator`. The `alias` is
the type you use in the configuration.

```yaml
# config/services.yaml
services:
    App\Routing\CategoryPrefixGenerator:
        public: true
        tags:
            - { name: enhavo_route.generator, alias: category_prefix }
```

```yaml
# config/packages/enhavo_routing.yaml
enhavo_routing:
    classes:
        App\Entity\Product:
            generators:
                prefix:
                    type: category_prefix
```

::: warning
The generator above doesn't check if the url is unique. Have a look at the
`PrefixGenerator` and the `UniquePrefixGenerator` service, if you need this.
:::
