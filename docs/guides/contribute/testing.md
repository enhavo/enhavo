## Testing

Add tests for bug fixes and new features. PHP tests are located in the
`Tests` directory of each bundle and run with PHPUnit.

```bash
$ bin/phpunit
```

To run only the tests of one bundle, pass its directory:

```bash
$ bin/phpunit src/Enhavo/Bundle/ResourceBundle
```

JavaScript tests are located in `tests/packages` and run with Vitest.

```bash
$ yarn test:unit
```

If you change the documentation, check that it still builds. The build fails,
e.g. on dead links.

```bash
$ yarn docs:build
```

The PHPUnit tests and the documentation build also run in the continuous
integration of every pull request.
