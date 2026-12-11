## Coding styles

PHP code follows the [Symfony coding standards](https://symfony.com/doc/current/contributing/code/standards.html).
Run the [PHP CS Fixer](https://cs.symfony.com/) before you commit. It also adds
the license header to new files.

```bash
$ bin/php-cs-fixer fix
```

For automated refactorings, e.g. when updating to a new PHP or Symfony
version, the project uses [Rector](https://getrector.com/).

```bash
$ bin/rector process --dry-run
```

Keep backward compatibility in mind. If your change breaks the public API of
a bundle, mark it as `BC-Break` in the pull request template.
