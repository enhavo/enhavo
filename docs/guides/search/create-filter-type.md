## Create filter type

Besides the index, you can store filter data for each entry, e.g. to search
only in products of a category. A filter type has two methods:

- `buildField` defines the field and its type, e.g. `FilterField::FIELD_TYPE_STRING`
  or `FilterField::FIELD_TYPE_DATE`.
- `buildFilter` adds the value of a model.

In this example we add a filter, that stores if a product is published.

```php
<?php
// src/Search/PublishedFilterType.php

namespace App\Search;

use Enhavo\Bundle\SearchBundle\Filter\FilterData;
use Enhavo\Bundle\SearchBundle\Filter\FilterDataBuilder;
use Enhavo\Bundle\SearchBundle\Filter\FilterField;
use Enhavo\Bundle\SearchBundle\Filter\Type\AbstractFilterType;

class PublishedFilterType extends AbstractFilterType
{
    public function buildFilter(array $options, $model, string $key, FilterDataBuilder $builder): void
    {
        $published = $model->getPublicationDate() && $model->getPublicationDate() <= new \DateTime();
        $builder->addData(new FilterData($key, $published ? 'yes' : 'no'));
    }

    public function buildField(array $options, string $key, FilterDataBuilder $builder): void
    {
        $builder->addField(new FilterField($key, FilterField::FIELD_TYPE_STRING));
    }

    public static function getName(): ?string
    {
        return 'published';
    }
}
```

Add the filter to the metadata of your entity:

```yaml
# config/packages/enhavo_search.yaml
enhavo_search:
    metadata:
        App\Entity\Product:
            filter:
                published:
                    type: published
```

See [filter data](/book/bundles/search-bundle/index) for more information.
