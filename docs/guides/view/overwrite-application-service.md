## Overwrite service

The logic of the admin frontend is located in services of the JavaScript
dependency injection container. You can replace any service by defining a
service with the same name in your `container.di.yaml`.

In this example we change the `FlashMessenger`, so messages are shown longer.

### Create service

Create your own class and extend from the original one.

```ts
// assets/admin/lib/FlashMessenger.ts
import {FlashMessage, FlashMessenger as BaseFlashMessenger} from "@enhavo/app/flash-message/FlashMessenger";

export class FlashMessenger extends BaseFlashMessenger
{
    public addMessage(message: FlashMessage)
    {
        message.ttl = 10;
        super.addMessage(message);
    }
}
```

### Overwrite definition

Redefine the service with the name of the original one. The definition is
replaced completely, so copy the arguments and tags of the original
definition, which you find in the `services` directory of the package.

```yaml
# assets/admin/container.di.yaml
services:
    '@enhavo/app/flash-message/FlashMessenger':
        from: './lib/FlashMessenger'
        import: FlashMessenger
        arguments:
            - '@enhavo/app/frame/FrameManager'
        tags:
            - { name: vue.service, service: 'flashMessenger', reactive: true }
```

Now every service that uses the `FlashMessenger` gets your class. See
[dependency injection](/book/packages/dependency-injection/index) for all
options.
