## Add slug

A slug is a url friendly version of a text, e.g. `running-shoe-x`. Unlike a
route, it's just a string property, that you can use in static routes like
`/product/{slug}`.

Implement the `Slugable` interface and add a public `slug` property.

```php
use Enhavo\Bundle\RoutingBundle\Model\Slugable;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product implements Slugable
{
    #[ORM\Column(type: 'string', nullable: true, unique: true)]
    public ?string $slug = null;

    // ...
}
```

Configure the `slug` generator to create the slug from the title, when the
product is saved.

```yaml
# config/packages/enhavo_routing.yaml
enhavo_routing:
    classes:
        App\Entity\Product:
            generators:
                slug:
                    type: slug
                    property: title
```

The generated slug is unique. If a slug already exists, a number is appended,
e.g. `running-shoe-x-1`. Use `unique: false` to disable this and `overwrite: true`
to update the slug every time the title changes.
