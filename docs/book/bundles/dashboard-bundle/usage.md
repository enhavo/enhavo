## Usage

In the following you see an example on how widgets are configured in
enhavo:

```yaml
enhavo_dashboard:
    widgets:
        article_number:
            type: number
            label: Total Articles
            repository: enhavo_article.article
            repository_method: findAll
```

In the example above, the widget key is `article_number`. The widget
type is `number`. You can configure the label shown with the `label` attribute.

The `number` widget calls `repository_method` on the `repository`, which is
the name of a resource or the id of a public service. Use
`repository_arguments` to pass arguments to the method. If the result is an
array or countable, the number of items is shown.

To create your own widget, see the [dashboard widget guide](/guides/dashboard-widget/index).
