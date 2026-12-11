## Generate url on save

Most users don't want to enter the url by hand. Configure a generator, that
creates the url from other properties, when the resource is saved.

```yaml
# config/packages/enhavo_routing.yaml
enhavo_routing:
    classes:
        App\Entity\Product:
            generators:
                prefix:
                    type: prefix
                    properties: title
```

The `prefix` generator creates the url from the `properties` and makes sure,
that it is unique. A product with the title *Running Shoe X* gets the url
`/running-shoe-x`. Existing urls are not changed, unless you set
`overwrite: true`.

| Option         | Description                                           |
|----------------|-------------------------------------------------------|
| `properties`   | One or more properties used for the url               |
| `format`       | Format with placeholders, e.g. `/product/{title}`     |
| `overwrite`    | Generate a new url, even if the route already has one |
| `date_format`  | Format for date properties, default `Y-m-d`           |
| `max_length`   | Maximum length of the url, default `255`              |
