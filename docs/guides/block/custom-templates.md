## Custom templates

To change how a block looks on your website, overwrite its template. Either
change the path in the configuration:

```yaml
# config/packages/enhavo_block.yaml
enhavo_block:
    blocks:
        gallery:
            type: gallery
            template: 'theme/block/gallery/custom.html.twig'
```

Or put a file with the same path into your `templates` directory. The
templates of enhavo are in `theme/block`, so for the gallery block save your
template as `templates/theme/block/gallery.html.twig`.

The block data is available in the variable `block`. To find out which
data is available, dump it in the template:

```twig
{{ dump(block) }}
```
