## Add listener

When a resource is saved or deleted in the admin, enhavo dispatches events
before and after the change. Use them to add your own logic, e.g. to send a
notification or to update other entities.

| Event                                | Constant                      |
|--------------------------------------|-------------------------------|
| `enhavo_resource.pre_create`         | `ResourceEvents::PRE_CREATE`  |
| `enhavo_resource.post_create`        | `ResourceEvents::POST_CREATE` |
| `enhavo_resource.pre_update`         | `ResourceEvents::PRE_UPDATE`  |
| `enhavo_resource.post_update`        | `ResourceEvents::POST_UPDATE` |
| `enhavo_resource.pre_delete`         | `ResourceEvents::PRE_DELETE`  |
| `enhavo_resource.post_delete`        | `ResourceEvents::POST_DELETE` |

The events are dispatched for all resources, so check the class of the
resource in your listener. The resource is available with `getSubject`.

```php
<?php
// src/EventListener/ProductSubscriber.php

namespace App\EventListener;

use App\Entity\Product;
use Enhavo\Bundle\ResourceBundle\Event\ResourceEvent;
use Enhavo\Bundle\ResourceBundle\Event\ResourceEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ProductSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            ResourceEvents::PRE_CREATE => 'preSave',
            ResourceEvents::PRE_UPDATE => 'preSave',
        ];
    }

    public function preSave(ResourceEvent $event): void
    {
        $product = $event->getSubject();

        if (!$product instanceof Product) {
            return;
        }

        $product->setTitle(trim($product->getTitle()));
    }
}
```

Event subscribers are registered automatically, because `autoconfigure` is
enabled for all classes in `src`.

The `pre_*` events are dispatched before the changes are flushed to the
database, so changes on the resource are saved as well. The `post_*` events
are dispatched after the flush.

::: tip
The events are dispatched by the `ResourceManager`. If you save a resource in
your own code, use `ResourceManager::save` instead of the entity manager, so
the events are dispatched as well.
:::
