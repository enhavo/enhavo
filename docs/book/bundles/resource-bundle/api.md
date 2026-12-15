## Resource API

For plain JSON APIs without forms, the resource bundle ships four generic endpoint types. They read, create, update and delete
a resource with the serializer only. No input or form configuration is needed.

| Type                  | Action                                                   | Response               |
|-----------------------|----------------------------------------------------------|------------------------|
| `resource_api_create` | Create a resource from the payload, validate and save it | `resource`             |
| `resource_api_read`   | Load the resource by the route's `{id}`                  | `resource`             |
| `resource_api_update` | Load by `{id}`, apply the payload, validate and save it  | `resource`             |
| `resource_api_delete` | Load by `{id}` and delete it                             | empty                  |

### Routes

The `resource` option is the resource name, as defined under `enhavo_resource.resources`.

```yaml
app_admin_api_book_create:
    path: /book/create
    methods: [POST]
    defaults:
        _expose: admin_api
        _endpoint:
            type: resource_api_create
            resource: app.book

app_admin_api_book_read:
    path: /book/{id}
    methods: [GET]
    defaults:
        _expose: admin_api
        _endpoint:
            type: resource_api_read
            resource: app.book

app_admin_api_book_update:
    path: /book/{id}/update
    methods: [POST]
    defaults:
        _expose: admin_api
        _endpoint:
            type: resource_api_update
            resource: app.book

app_admin_api_book_delete:
    path: /book/{id}/delete
    methods: [DELETE]
    defaults:
        _expose: admin_api
        _endpoint:
            type: resource_api_delete
            resource: app.book
```

### Options

| Option            | Default                 | Description                                                                       |
|-------------------|-------------------------|-----------------------------------------------------------------------------------|
| `resource`        | required                | Resource name, e.g. `app.book`                                                    |
| `groups`          | `['endpoint']`          | Serializer groups for the `resource` in the response                              |
| `populate_groups` | `['endpoint.populate']` | Serializer groups of the fields the payload may populate (create and update only) |
| `permission`      | `null`                  | If set, `denyAccessUnlessGranted()` is called with it                             |

::: warning
Without `permission` no access check runs. Set it, or protect the route with the firewall, if the
resource must not be readable or writable by everyone who can reach the route.
:::

For `read`, `update` and `delete` the loaded resource is passed as subject to the permission check, so a voter can
decide per object.

### Serialization groups

Which fields are returned and which can be populated is defined by serialization groups on the model.
Fields of the payload that are not in `populate_groups` are ignored, so never put `id`, timestamps or
relations a client must not change into `endpoint.populate`. Define the groups with attributes on the model, or in yaml,
e.g. in `config/serializer/` of the app or `Resources/config/serialization.yaml` of a bundle.

::: code-group

```php [Attributes]
namespace App\Entity;

use Symfony\Component\Serializer\Attribute\Groups;

class Book
{
    #[Groups(['endpoint'])]
    public ?int $id = null;

    #[Groups(['endpoint', 'endpoint.populate'])] // [!code focus]
    public ?string $title = null; // [!code focus]

    #[Groups(['endpoint'])]
    public ?\DateTime $createdAt = null;
}
```

```yaml [YAML]
App\Entity\Book:
    attributes:
        id:
            groups: ['endpoint']
        title: # [!code focus]
            groups: ['endpoint', 'endpoint.populate'] # [!code focus]
        createdAt:
            groups: ['endpoint']
```

:::

The model class is taken from the resource configuration, so an overwritten model class is used automatically.

### Request and response

Create and update take the fields as JSON body.

```http
POST /admin/api/book/5/update
Content-Type: application/json

{ "title": "New title" }
```

```json
{ "resource": { "id": 5, "title": "New title", "createdAt": "2026-10-17T12:00:00+00:00" } }
```

If the resource is not valid, it is not saved and the endpoint responds with status `400`:

```json
{ "errors": [{ "property": "title", "message": "This value is too long." }] }
```

If no resource exists for `{id}`, the endpoint responds with status `404`.

### API documentation

The types describe themselves for the [API documentation](/book/bundles/api-bundle/index#api-documentation). Add `_describe` to the route,
and the request body and response are documented with the fields of `groups` and `populate_groups`.

```yaml
app_admin_api_book_update:
    path: /book/{id}/update
    methods: [POST]
    defaults:
        _describe: true
        _endpoint:
            type: resource_api_update
            resource: app.book
```

::: tip
The documented HTTP method is fixed per type: `GET` for read, `POST` for create and update, `DELETE` for delete.
Use these methods in your routes to keep the documentation correct.
:::
