## Add search for entity

The search is part of the `EnhavoSearchBundle`. Follow the
[installation](/book/bundles/search-bundle/index) first, if it's not part of
your project yet.

In this example we make the products from the [get started](/guides/get-started/index)
guide searchable.

### Mark properties

Mark the properties that should be indexed with the `Index` attribute. The
first argument is the index type, the second are its options. Use `weight` to
define which properties are more important.

```php
<?php
// src/Entity/Product.php

namespace App\Entity;

use Enhavo\Bundle\SearchBundle\Attribute\Index;

class Product
{
    #[Index('text', ['weight' => 30])]
    private ?string $title = null;

    #[Index('text', ['weight' => 5])]
    private ?string $description = null;

    // ...
}
```

The `property` option is set to the name of the property automatically. You
can also define the index with yaml, see [indexing](/book/bundles/search-bundle/index).

### Define root class

Only root classes are indexed. Each root class appears as an own entry in
the search results.

```yaml
# config/packages/enhavo_search.yaml
enhavo_search:
    index:
        classes:
            - App\Entity\Product
```

### Build index

Products are indexed automatically when they are created or updated in the
admin. To index all existing products, run:

```bash
$ bin/console enhavo:search:index
```

Now you can search programmatically with the search engine, see
[search](/book/bundles/search-bundle/index).
