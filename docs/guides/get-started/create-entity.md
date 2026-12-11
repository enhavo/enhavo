## Create Entity

In the next steps we build a small admin for products. A product has
three properties: `id`, `title` and `price`. We start with the entity,
the PHP class that holds the data and is stored in the database.

### Creating an Entity Class

Entities live in the directory `src/Entity` with the namespace
`App\Entity`. The skeleton configures Doctrine to read the mapping from
PHP attributes in this directory, so you don't need any other mapping
files.

```php
<?php
// src/Entity/Product.php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'app_product')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $price = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): void
    {
        $this->title = $title;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(?int $price): void
    {
        $this->price = $price;
    }
}
```

Let's take a look at the attributes:

- `#[ORM\Entity]` marks the class as an entity. With `repositoryClass` we
  tell Doctrine which repository to use for this entity. We will create
  it in the next step.
- `#[ORM\Table]` is optional and defines the name of the database table.
  Prefixing your tables with `app_` keeps them apart from the enhavo
  tables.
- `#[ORM\Id]` and `#[ORM\GeneratedValue]` mark `id` as the primary key,
  which is generated automatically by the database. Enhavo uses the
  `getId()` method to identify a resource, e.g. in the urls of the admin.
- `#[ORM\Column]` maps a property to a column. Other common types are
  `text`, `float`, `boolean` or `datetime`. With `nullable` you define if
  the column may be `NULL` (the default is `false`).

We store the price as an integer in cents, so `1.78 USD` will be saved as
`178`. This avoids rounding problems you would get with floats.

You can find more information about the mapping in the
[Doctrine documentation](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/attributes-reference.html).

### Creating a Repository Class

Database queries for an entity belong in its repository. Repositories
live in `src/Repository`. Extend the `EntityRepository` from enhavo, it
adds the methods that enhavo needs to filter and paginate the list in the
admin.

```php
<?php
// src/Repository/ProductRepository.php

namespace App\Repository;

use Enhavo\Bundle\ResourceBundle\Repository\EntityRepository;

class ProductRepository extends EntityRepository
{
}
```

An empty repository is enough for now. Later you can add your own query
methods here.

### Update Database

We have the entity, but no table in the database yet. Doctrine can
compare your mapping with the current database and generate a migration
with the needed SQL statements:

```bash
$ docker compose exec app bin/console doctrine:migrations:diff
```

The migration is created in the `migrations` directory. Check it and
execute it with:

```bash
$ docker compose exec app bin/console doctrine:migrations:migrate
```

Commit the migration files together with your code. That way every
other installation, like the ones of your colleagues or your production
server, gets the same database changes with `doctrine:migrations:migrate`.

::: tip
You can also create entities with `bin/console make:entity`. It asks you
for the properties and writes the class for you. You can find a good
explanation in the [Symfony documentation](https://symfony.com/doc/current/doctrine.html#creating-an-entity-class).
:::
