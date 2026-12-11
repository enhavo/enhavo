## Add custom filter

Filters are shown above the list in the admin and narrow down the
resources of a grid. Enhavo comes with filters for text, booleans, options,
entities, dates and more. Have a look at the [filter reference](/reference/filter/index).

```yaml
# config/resources/product.yaml
enhavo_resource:
    grids:
        app.product:
            filters:
                title:
                    type: text
                    property: title
                    label: Title
                    initial_active: true
```

If the existing filters don't fit, create your own filter type. In this
example we add a checkbox to show only products that are already
published, which means their `publicationDate` is in the past.

### Create Filter Type

A filter type extends `AbstractFilterType`. The method `buildQuery` gets the
value the user entered and adds conditions to the `FilterQuery`.

We use the `BooleanType` as parent. It already renders a checkbox in the
frontend, so we only need to change the query.

```php
<?php
// src/Filter/PublishedFilterType.php

namespace App\Filter;

use Enhavo\Bundle\ResourceBundle\Filter\AbstractFilterType;
use Enhavo\Bundle\ResourceBundle\Filter\FilterQuery;
use Enhavo\Bundle\ResourceBundle\Filter\Type\BooleanType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PublishedFilterType extends AbstractFilterType
{
    public function buildQuery($options, FilterQuery $query, mixed $value): void
    {
        if (!$value) {
            return;
        }

        $query->addWhere($options['property'], FilterQuery::OPERATOR_LESS_EQUAL, new \DateTime());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'Published only',
            'property' => 'publicationDate',
        ]);
    }

    public static function getParentType(): ?string
    {
        return BooleanType::class;
    }

    public static function getName(): ?string
    {
        return 'published';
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
            filters:
                published:
                    type: published
```

### Filter query

The `FilterQuery` is a small layer on top of the Doctrine query builder.
These are the most important methods:

| Method                                               | Description                                       |
|------------------------------------------------------|---------------------------------------------------|
| `addWhere($property, $operator, $value, $joinPath)`  | Add a condition, e.g. `FilterQuery::OPERATOR_LIKE` |
| `addOrderBy($property, $order, $joinPath)`           | Add sorting                                       |
| `or()`                                               | Combine conditions with `OR`                      |
| `getQueryBuilder()`                                  | Access the Doctrine query builder directly        |

To filter on a property of a relation, pass the path to the relation as
array, e.g. `$query->addWhere('name', FilterQuery::OPERATOR_EQUALS, $value, ['category'])`.

### Own frontend component

A filter is rendered by the vue component in the `component` option and
uses the frontend model in the `model` option, e.g. `filter-checkbox` and
`BooleanFilter`. If you need your own input, create a component and a model
and register them the same way as for actions, see the
[action guide](/guides/action/index#add-action-model). The model must be
tagged with `enhavo_app.filter`.
