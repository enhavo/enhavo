## Dynamic routing

With static routes, the url of a product is defined by a pattern, e.g.
`/product/{id}`. With the `EnhavoRoutingBundle`, each product can have its own
url, which the user can edit in the admin, e.g. `/shoes/running-shoe-x`. The
url is stored in a `Route` entity.

### Relation

Add a relation to the route and implement the `Routeable` interface.

```php
<?php
// src/Entity/Product.php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Enhavo\Bundle\RoutingBundle\Model\Routeable;
use Enhavo\Bundle\RoutingBundle\Model\RouteInterface;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product implements Routeable
{
    #[ORM\ManyToOne(targetEntity: RouteInterface::class, cascade: ['persist', 'refresh', 'remove'])]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?RouteInterface $route = null;

    public function getRoute(): ?RouteInterface
    {
        return $this->route;
    }

    public function setRoute(?RouteInterface $route): void
    {
        $this->route = $route;
    }

    // ...
}
```

### Form

Add the `RouteType` to the form, so the user can edit the url.

```php
use Enhavo\Bundle\RoutingBundle\Form\Type\RouteType;

$builder->add('route', RouteType::class);
```

### Controller

Finally, map the class to a controller. If a url of a route is requested, the
controller is called with the entity as `$contentDocument` argument.

```yaml
# config/packages/cmf_routing.yaml
cmf_routing:
    dynamic:
        controllers_by_class:
            App\Entity\Product: App\Controller\ProductController::showAction
```

```php
<?php
// src/Controller/ProductController.php

namespace App\Controller;

use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends AbstractController
{
    public function showAction(Product $contentDocument): Response
    {
        return $this->render('theme/product/show.html.twig', [
            'product' => $contentDocument,
        ]);
    }
}
```
