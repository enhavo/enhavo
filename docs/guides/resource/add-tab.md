## Add Tab

The edit view of a resource can be split into tabs. Each tab of type `form`
shows the fields listed in its `arrangement`. Fields that are not listed in
any tab are not shown.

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
                        price | currency
                description:
                    label: Description
                    type: form
                    arrangement: |
                        description
```

Each line of the arrangement is a row. Separate fields with `|` to put them
next to each other. By default, fields in a row have the same width. Add a
size in curly brackets to change the ratio, e.g. `price {2} | currency {1}`.

The arrangement can also be written as a list:

```yaml
arrangement:
    - title
    - price | currency
```

If you leave out the `arrangement`, all fields of the form are shown in this
tab.
