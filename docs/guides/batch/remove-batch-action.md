## Remove batch action

Maybe you don't want users to delete products with a batch action. Because
the `delete` batch action is inherited from `enhavo_resource.grid`, you
can't just leave it out. Disable it instead. Batch actions with the same key
are replaced as a whole, so you have to repeat the `type`:

```yaml
# config/resources/product.yaml
enhavo_resource:
    grids:
        app.product:
            batches:
                delete:
                    type: delete
                    enabled: false
```

If there is no batch action left, the checkboxes and the dropdown in the list
are hidden.

A batch action is also hidden if the user doesn't have the role defined in
its `permission` option. So instead of disabling it for everyone, you can
restrict it to some users:

```yaml
enhavo_resource:
    grids:
        app.product:
            batches:
                delete:
                    type: delete
                    permission: ROLE_APP_PRODUCT_DELETE
```
