## Add auto complete

If a resource has a relation to another entity with a lot of entries, a
select field with all entries is not usable anymore. Use the
`AutoCompleteEntityType` instead. It loads the choices from an api route,
while the user is typing.

In this example a product has a relation to a manufacturer, which is a
resource `app.manufacturer`.

### Add repository method

The endpoint calls a repository method with the search term and a limit.

```php
<?php
// src/Repository/ManufacturerRepository.php

namespace App\Repository;

use Enhavo\Bundle\ResourceBundle\Repository\EntityRepository;

class ManufacturerRepository extends EntityRepository
{
    public function findByTerm(string $term, int $limit): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.name LIKE :term')
            ->setParameter('term', sprintf('%%%s%%', $term))
            ->orderBy('m.name')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
```

### Add search route

Add an api route with the `auto_complete` endpoint. `choice_label` is the
property that is shown to the user.

```yaml
# config/routes/admin_api/manufacturer.yaml
app_admin_api_manufacturer_auto_complete:
    path: /manufacturer/auto-complete
    methods: [GET]
    defaults:
        _expose: admin_api
        _endpoint:
            type: auto_complete
            resource: app.manufacturer
            repository_method: findByTerm
            choice_label: name
```

### Add form

Use the route in your form type.

```php
use App\Entity\Manufacturer;
use Enhavo\Bundle\FormBundle\Form\Type\AutoCompleteEntityType;

$builder->add('manufacturer', AutoCompleteEntityType::class, [
    'label' => 'Manufacturer',
    'class' => Manufacturer::class,
    'route' => 'app_admin_api_manufacturer_auto_complete',
]);
```

With `'multiple' => true` the user can select more than one entry, e.g. for a
`ManyToMany` relation.

The same endpoint can be used for the `auto_complete_entity` filter in a grid,
see the [filter reference](/reference/filter/index).
