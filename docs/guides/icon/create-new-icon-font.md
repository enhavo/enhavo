## Create new icon font

Enhavo generates icon fonts from svg files with the `fantasticon` vite
plugin. The admin already has an icon font with the
[Material icons](https://fonts.google.com/icons), so you can use their names
in options like `icon: shopping_cart`.

For your theme, you can generate your own icon font. Add the plugin to the
`vite.config.js` of your theme:

```js
// assets/theme/vite.config.js
import path from 'node:path'
import {fantasticon} from "@enhavo/framework/vite/fantasticon-plugin/plugin.js";

export default defineConfig({
    plugins: [
        // ... other plugins
        fantasticon({
            name: 'theme-icon',
            prefix: 'theme-icon',
            inputDir: path.resolve(import.meta.dirname, 'icons'),
            outputDir: path.resolve(import.meta.dirname, '../../public/build/theme'),
        }),
    ],
    // ...
})
```

| Option      | Description                                         |
|-------------|-----------------------------------------------------|
| `name`      | Name of the font                                    |
| `prefix`    | Prefix of the css classes                           |
| `inputDir`  | Directory with your svg icons                       |
| `outputDir` | Directory where the font files are written on build |
| `codepoints`| Fixed codepoints for your icons, see below          |

Import the font in your entrypoint. The name after `fantasticon:` must match
the `name` option.

```js
// assets/theme/entrypoints/main.js
import "fantasticon:theme-icon";
```

Now you can use the icons in your templates with the prefix and the filename
of the svg.

```html
<span class="theme-icon-circle"></span>
```
