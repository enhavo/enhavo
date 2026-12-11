## Customize styles

To change the styles of the admin, add your own style file and import it in
the admin entrypoint after the kernel import.

```scss
// assets/admin/styles/custom.scss
.app-view {
    background-color: #f8f8f8;
}
```

```js
// assets/admin/entrypoints/application.js
import container from "../container.di.yaml";
import {Kernel} from "@enhavo/app/kernel/Kernel";
import '../styles/custom.scss' // [!code ++]

// ...
```

Rebuild the assets with `yarn build`, or use `yarn admin:dev` while you are
working on the styles.
