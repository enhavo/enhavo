## Add JavaScript

The assets of a project are split into two builds, each with its own
`vite.config.js`:

- `assets/admin` for the enhavo admin
- `assets/theme` for your website

Both are built with `yarn build`. During development, use the dev servers
`yarn admin:dev` and `yarn theme:dev`, which reload your changes
automatically. Read more about the setup in [Vite](/book/general/vite).

### Use a stimulus controller

The easiest way to add JavaScript to your website is a
[stimulus](https://stimulus.hotwired.dev/) controller. Every file in
`assets/theme/controllers` that ends with `Controller` is registered
automatically. The name is the filename without `Controller` in kebab case,
so `SliderController.ts` is available as `slider`.

```ts
// assets/theme/controllers/SliderController.ts
import { Controller } from "@hotwired/stimulus";

export default class extends Controller
{
    static targets = ['slide'];

    declare readonly slideTargets: HTMLElement[];

    private index = 0;

    next()
    {
        this.slideTargets[this.index].hidden = true;
        this.index = (this.index + 1) % this.slideTargets.length;
        this.slideTargets[this.index].hidden = false;
    }
}
```

Use it in your template with the `data-controller` attribute.

```twig
<div data-controller="slider">
    <div data-slider-target="slide">One</div>
    <div data-slider-target="slide" hidden>Two</div>
    <button data-action="slider#next">Next</button>
</div>
```

Controllers are only executed if an element with the controller exists on
the page, so you don't have to care about loading them on the right page.

### Add code to the entrypoint

Code that should run on every page can be imported in the entrypoint of the
theme. The skeleton uses `assets/theme/entrypoints/main.js`.

```js
// assets/theme/entrypoints/main.js
import container from "../container.di.yaml";
import {Kernel} from "@enhavo/app/kernel/Kernel";
import '../styles/base.scss'
import '../lib/tracking' // [!code ++]

let kernel = new Kernel(container);
kernel.boot();
```

### Add an entrypoint

If you have a lot of code that is only needed on a single page, put it into
its own entrypoint. Add it to the `input` of your `vite.config.js`:

```js
// assets/theme/vite.config.js
build: {
    rollupOptions: {
        input: [
            '/entrypoints/main.js',
            '/entrypoints/configurator.js', // [!code ++]
        ]
    }
},
```

And load it in the template of that page. The second argument is the name of
the build.

```twig
{% block main %}
    {{ vite_css_tags('entrypoints/configurator.js', 'theme') }}
    {{ vite_js_tags('entrypoints/configurator.js', 'theme') }}
    {# ... #}
{% endblock %}
```

### Static files

Files that are not imported anywhere, like images or favicons, go into the
`public` folder of the build, e.g. `assets/theme/public/images/logo.png`. Use
the twig `asset` function with the package `vite`, which works in dev and
build mode.

```twig
<img src="{{ asset('/build/theme/images/logo.png', 'vite') }}" />
```
