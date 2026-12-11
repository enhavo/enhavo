## Show media in theme

To show a file on your website, pass it to the template as normalized data.
In an endpoint, use the `normalize` function with the group `endpoint`.

```php
public function handleRequest($options, Request $request, Data $data, Context $context)
{
    $product = $this->findProduct($request);

    $data->set('picture', $this->normalize($product->getPicture(), null, ['groups' => ['endpoint']]));
    $data->set('gallery', $this->normalize($product->getGallery(), null, ['groups' => ['endpoint']]));
}
```

In the template, use the twig function `media_url` to get the url of the
file. The second argument is the name of a format. Formats are variants of
the file, e.g. resized images, see [format](/book/bundles/media-bundle/index).

```twig
{% if picture %}
    <img src="{{ media_url(picture, 'product_detail') }}" alt="{{ media_parameter(picture, 'alt') }}">
{% endif %}

{% for file in gallery %}
    <a href="{{ media_url(file) }}">
        <img src="{{ media_url(file, 'product_thumbnail') }}" alt="{{ media_parameter(file, 'alt') }}">
    </a>
{% endfor %}
```

```yaml
# config/packages/enhavo_media.yaml
enhavo_media:
    formats:
        product_detail:
            type: image
            width: 1200
            height: 800
        product_thumbnail:
            type: image
            width: 300
            height: 200
```

The formats are created the first time they are requested.
