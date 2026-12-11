## Validation

Forms in enhavo are normal Symfony forms, so you validate them with the
[Symfony validator](https://symfony.com/doc/current/validation.html). Add the
constraints as attributes to your entity.

```php
<?php
// src/Entity/Product.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    #[Assert\NotBlank(groups: ['default'])]
    #[Assert\Length(max: 255, groups: ['default'])]
    private ?string $title = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\PositiveOrZero(groups: ['default'])]
    private ?int $price = null;

    // ...
}
```

If the user saves the form in the admin, the errors are shown next to the
fields.

::: warning
The admin validates the group `default` (lowercase). This is not the same as
the Symfony group `Default`, which is used for constraints without `groups`.
So you have to add `groups: ['default']` to each constraint, otherwise it is
not validated in the admin.
:::

### Validation groups

You can change the validated groups per input, e.g. if some fields are only
required in a special form.

```yaml
# config/resources/product.yaml
enhavo_resource:
    inputs:
        app.product:
            validation_groups: ['default', 'admin']
```

```php
#[Assert\NotBlank(groups: ['admin'])]
private ?string $description = null;
```
