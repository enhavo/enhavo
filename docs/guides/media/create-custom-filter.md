## Create custom filter

A format applies one or more filters to a file, e.g. to resize or compress
an image. See the [media filter reference](/reference/media-filter/index) for
all filters. If you need another one, write your own filter.

In this example we create a filter, that converts an image to grayscale.

```php
<?php
// src/Media/GrayscaleFilter.php

namespace App\Media;

use Enhavo\Bundle\MediaBundle\Filter\AbstractFilter;
use Enhavo\Bundle\MediaBundle\Model\FilterSetting;
use Imagine\Gd\Imagine;

class GrayscaleFilter extends AbstractFilter
{
    public function apply($file, FilterSetting $setting)
    {
        $content = $this->getContent($file);

        $image = (new Imagine())->load($content->getContent());
        $image->effects()->grayscale();
        $image->save($content->getFilePath(), [
            'format' => $setting->getSetting('format', 'jpg'),
        ]);
    }

    public function getType()
    {
        return 'grayscale';
    }
}
```

`getContent` returns the content of the file or of the format, which is
changed by the previous filters. Write the result back to its file path.
`FilterSetting` contains the options of the format configuration.

Register the filter with the tag `enhavo.media_filter`. The `alias` is the
type you use in the configuration.

```yaml
# config/services.yaml
services:
    App\Media\GrayscaleFilter:
        public: true
        tags:
            - { name: enhavo.media_filter, alias: grayscale }
```

Now you can use the filter in a format, also chained with other filters.

```yaml
# config/packages/enhavo_media.yaml
enhavo_media:
    formats:
        team_member:
            -
                type: image
                width: 400
                height: 400
            -
                type: grayscale
```

If you change a format, the existing files are not updated automatically.
Use `bin/console enhavo:media:refresh-format` to create them again.
