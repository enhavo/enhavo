## Bind icon to unicode

Every icon gets a unicode codepoint in the font. If you add or remove icons,
the codepoints of the other icons may change. This is a problem if the
codepoint is used directly, e.g. in a css `content`. Use the option
`codepoints` to bind an icon to a fixed codepoint.

```js
// assets/theme/vite.config.js
fantasticon({
    name: 'theme-icon',
    // ...
    codepoints: {
        'circle': 0xf101,
        'square': 0xf102,
    },
}),
```
