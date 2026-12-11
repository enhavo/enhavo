## Conventions

### Repository

enhavo is a mono repository. All PHP bundles are located in
`src/Enhavo/Bundle` and all JavaScript packages in `packages`. They are split
into their own repositories automatically. The `playground/app` directory
contains an application to try out your changes.

Create pull requests against the version branch you want to change, e.g.
`0.16`, and fill out the pull request template. Use the `Backport` field, if
the change should be applied to other versions as well.

### Commit messages

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org),
e.g. `feat: add price column` or `fix: wrong label in batch action`.

### Names

- Route names use underscores, not camel case. They are made of the vendor,
  the bundle, the area, the resource and the action, e.g.
  `enhavo_page_admin_page_index` or `enhavo_page_admin_api_page_index` for
  the api route.
- Resource, grid and input names are made of the bundle and the resource,
  e.g. `enhavo_page.page`.
- Type names, which are used in the configuration, are snake case, e.g.
  `auto_complete_entity`.
