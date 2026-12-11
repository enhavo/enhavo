## Extend from resource

Sometimes you want to add more properties to an entity from enhavo, e.g. a
subtitle for pages. Because the entity is in the vendor directory, you
can't change it. Instead you extend it with single table inheritance.

### Extend entity

Create a class that extends the enhavo entity and add your properties.

```php
<?php
// src/Entity/Page.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Page extends \Enhavo\Bundle\PageBundle\Entity\Page
{
    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $subtitle = null;

    // ... getter and setter
}
```

### Extend doctrine

Doctrine needs the inheritance information on the parent class, which you
can't change. The `EnhavoDoctrineExtensionBundle` adds it for you. Define the
parent with `extends` and a unique `discrName`.

```yaml
# config/packages/enhavo_doctrine_extension.yaml
enhavo_doctrine_extension:
    metadata:
        App\Entity\Page:
            extends: Enhavo\Bundle\PageBundle\Entity\Page
            discrName: 'app'
```

Read more about it in [extend](/book/bundles/doctrine-extension-bundle/index).

### Change resource

Tell enhavo to use your class for the resource. Your configuration has a
higher priority than the one from the bundle, so only the model is replaced.

```yaml
# config/resources/page.yaml
enhavo_resource:
    resources:
        enhavo_page.page:
            classes:
                model: App\Entity\Page
```

### Update doctrine interface

Other entities refer to the page over its interface. Resolve the interface to
your class, so these relations use it as well.

```yaml
# config/packages/doctrine.yaml
doctrine:
    orm:
        resolve_target_entities:
            Enhavo\Bundle\PageBundle\Model\PageInterface: App\Entity\Page
```

Now create a migration for the new column with
`bin/console doctrine:migrations:diff`, and add the new property to the form
by extending the form type of the page.
