## Add icon

To add an icon, put the svg file into the `inputDir` of your font. The
filename without extension is the name of the icon.

```
assets/theme
├── icons
│   ├── circle.svg
│   └── square.svg
└── vite.config.js
```

While the vite dev server is running, the font is regenerated automatically
when you add or change an icon. For production, the font is generated with
`yarn build`.
