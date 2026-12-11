## Create index type

An index type extracts the text of a property, that should be indexed. Enhavo
comes with the types `text`, `html`, `model` and `collection`, see the
[reference](/reference/search-index/index).

In this example we index a list of tags, which is stored as an array.

```php
<?php
// src/Search/TagsIndexType.php

namespace App\Search;

use Enhavo\Bundle\SearchBundle\Index\IndexData;
use Enhavo\Bundle\SearchBundle\Index\IndexDataBuilder;
use Enhavo\Bundle\SearchBundle\Index\Type\AbstractIndexType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccess;

class TagsIndexType extends AbstractIndexType
{
    public function buildIndex(array $options, $model, IndexDataBuilder $builder): void
    {
        $tags = PropertyAccess::createPropertyAccessor()->getValue($model, $options['property']);

        foreach ($tags ?? [] as $tag) {
            $builder->addIndex(new IndexData($tag, $options['weight']));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('property');
        $resolver->setDefaults([
            'weight' => 1,
        ]);
    }

    public static function getName(): ?string
    {
        return 'tags';
    }
}
```

Each `IndexData` has a value and a weight. The type is registered
automatically, because `autoconfigure` is enabled for all classes in `src`.

```php
#[Index('tags', ['weight' => 10])]
private array $tags = [];
```
