## Create endpoint

In enhavo you write endpoints instead of controllers. An endpoint is a class
with a `handleRequest` method, like an action of a controller. But it doesn't
return a response. It only adds data, and the format of the request decides
how the response looks like. So the same endpoint can render a twig template
for the website and deliver json for an api. Read more about it in
[endpoints](/book/bundles/api-bundle/index).

::: tip
Normal Symfony controllers still work. The skeleton loads all controllers in
`src/Controller`. Use them if you don't need the features of an endpoint.
:::

### Create endpoint

In this example we create a page on the website that shows a product.

```php
<?php
// src/Endpoint/ProductEndpointType.php

namespace App\Endpoint;

use App\Repository\ProductRepository;
use Enhavo\Bundle\ApiBundle\Data\Data;
use Enhavo\Bundle\ApiBundle\Endpoint\AbstractEndpointType;
use Enhavo\Bundle\ApiBundle\Endpoint\Context;
use Enhavo\Bundle\FrameworkBundle\Endpoint\Type\ViewEndpointType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/product/{id}', name: 'app_product_show', defaults: ['_format' => 'html'])]
#[Route(path: '/api/product/{id}', name: 'app_api_product_show', defaults: ['_format' => 'json'])]
class ProductEndpointType extends AbstractEndpointType
{
    public function __construct(
        private readonly ProductRepository $repository,
    ) {
    }

    public function handleRequest($options, Request $request, Data $data, Context $context)
    {
        $product = $this->repository->find($request->attributes->get('id'));

        if (null === $product) {
            throw new NotFoundHttpException();
        }

        $data->set('title', $product->getTitle());
        $data->set('price', $product->getPrice());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'template' => 'theme/product/show.html.twig',
        ]);
    }

    public static function getParentType(): ?string
    {
        return ViewEndpointType::class;
    }
}
```

The `ViewEndpointType` as parent renders the `template` if the format is
`html`. With the format `json`, the data is returned as json. So
`/product/1` shows the page and `/api/product/1` returns:

```json
{
    "title": "My product",
    "price": 178
}
```

::: info Note
The data must be scalar values or arrays. If you have an object, you have to
normalize it first.
:::

All values of the data are available as variables in the template.

```twig
{# templates/theme/product/show.html.twig #}
{% extends 'theme/base.html.twig' %}

{% block main %}
    <h1>{{ title }}</h1>
    <p>{{ (price / 100)|number_format(2) }} USD</p>
{% endblock %}
```

### Routing

The skeleton loads all endpoints with a `Route` attribute in `src/Endpoint`:

```yaml
# config/routes.yaml
endpoint:
    resource: ../src/Endpoint
    type: endpoint
```

Instead of attributes, you can also define the route in yaml and pass
options to the endpoint. This way you can use the same endpoint for different
routes.

```yaml
# config/routes/product.yaml
app_product_show:
    path: /product/{id}
    defaults:
        _format: html
        _endpoint:
            type: App\Endpoint\ProductEndpointType
            template: theme/product/show.html.twig
```

### Change the response

Use the `Context` to change the response, e.g. the status code or to return
a redirect.

```php
use Symfony\Component\HttpFoundation\RedirectResponse;

public function handleRequest($options, Request $request, Data $data, Context $context)
{
    $product = $this->repository->find($request->attributes->get('id'));

    if (null === $product) {
        $context->setResponse(new RedirectResponse('/'));
        return;
    }

    // ...
}
```
