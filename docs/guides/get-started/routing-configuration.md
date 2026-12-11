## Routing and Configuration

Now we connect everything to an enhavo resource. A resource in enhavo
consists of three parts:

- the **resource** itself, which names the entity, repository and factory,
- a **grid**, which configures the list in the admin (columns, filters, actions),
- an **input**, which configures the create and edit view (form, tabs, actions).

### Add configuration

All yaml files in `config/resources` are loaded automatically, so we
create one file for our product.

```yaml
# config/resources/product.yaml
enhavo_resource:
    resources:
        app.product:
            classes:
                model: App\Entity\Product
                repository: App\Repository\ProductRepository

    grids:
        app.product:
            extends: enhavo_resource.grid
            resource: app.product
            filters:
                title:
                    type: text
                    property: title
                    label: Title
            columns:
                title:
                    type: text
                    property: title
                    label: Title
                    width: 9
                price:
                    type: text
                    property: price
                    label: Price (cent)
                    width: 3

    inputs:
        app.product:
            extends: enhavo_resource.input
            resource: app.product
            form: App\Form\Type\ProductType
            tabs:
                main:
                    label: Product
                    type: form
```

`app.product` is the name of our resource. We use it for the grid and
input as well, so it's easy to see what belongs together.

Grid and input extend `enhavo_resource.grid` and `enhavo_resource.input`.
These base configurations already contain the default actions, like
create and filter in the list, save and delete in the edit view and a
batch action to delete multiple products at once.

The `width` of the columns is based on a 12 column layout. The price is
shown in cents here. To show it as currency, you can write your own column
type, see the [column guide](/guides/column/index).

### Generate routes

The admin needs two kinds of routes for our resource:

- **admin routes** render the pages of the admin, e.g. the list or the edit view.
- **admin api routes** deliver the data for these pages and save the form.

Enhavo has a maker command which generates both:

```bash
$ bin/console make:enhavo:routing app.product

 created: config/routes/admin/product.yaml
 created: config/routes/admin_api/product.yaml
```

The generated routes are named after the resource, e.g.
`app_admin_product_index` for the list and `app_admin_api_product_index`
for its api. Later you can edit these files to customize the routes.

### Add menu entry

To navigate to our products, we add a menu entry in
`config/packages/enhavo_app.yaml`:

```yaml
# config/packages/enhavo_app.yaml
enhavo_app:
    menu:
        dashboard:
            type: dashboard
        # ...
        product:
            type: link
            label: Products
            route: app_admin_product_index
            icon: shopping_cart
```

The `icon` can be any [Material icon](https://fonts.google.com/icons) name.

If you want to restrict the menu entry to users with a specific role,
add a `permission`, e.g. `permission: ROLE_APP_PRODUCT_INDEX`. Super
admins see every entry.

### Finished

Now we have done all steps to add our own model to enhavo. Clear the
cache:

```bash
$ bin/console cache:clear
```

See the result in your browser under `http://localhost:8080/admin`. You
should be able to create and edit products.
