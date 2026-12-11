## Customize Rendering

### Arrange fields

The admin renders the fields in the order they are added in the form type.
To change the order or to split the form into several tabs, use the
`arrangement` option of the tabs in your input.

```yaml
# config/resources/product.yaml
enhavo_resource:
    inputs:
        app.product:
            tabs:
                main:
                    label: Product
                    type: form
                    arrangement: |
                        title
                        price
                description:
                    label: Description
                    type: form
                    arrangement: |
                        description
                        manufacturer
```

### Change the component of a field

The forms in the admin are rendered with vue, not with twig. Each form type
is mapped to a vue component. To change how a field looks, read the
[vue form guide](/guides/vue-form/index).
