<template>
    <div class="page-block-list">
        <h1>Block list</h1>
        <p class="page-block-list__intro">
            The bar on the right is the scrollbar: a map of the whole list. Drag the blue box or click anywhere to scroll,
            click a block name to jump to it, drag a block name to move the block, even into a column.
        </p>

        <details class="page-block-list__compose" open>
            <summary>Arrange content with AI</summary>
            <p class="page-block-list__intro">
                Paste a text, add pictures and, if you like, instructions. The AI looks at both and suggests blocks: a picture lands
                next to the text it fits, pictures that belong together become a gallery. Check the suggestion, then replace the list or add it to the end.
            </p>
            <e-block-compose v-model="content" :block-types="blockTypes" :root-types="rootTypes"></e-block-compose>
        </details>

        <div class="page-block-list__options">
            <span class="page-block-list__switch" role="group" aria-label="Add menu">
                <button v-for="mode in addMenus" :key="mode.value" type="button" :class="{'is-active': addMenu === mode.value}" :aria-pressed="addMenu === mode.value" @click="addMenu = mode.value">{{ mode.label }}</button>
            </span>
            <button type="button" @click="addMany">Add 20 blocks</button>
            <button type="button" @click="showJson = !showJson">{{ showJson ? 'Hide' : 'Show' }} data</button>
        </div>

        <div class="page-block-list__layout">
            <e-block-list v-model="content" :block-types="blockTypes" :root-types="rootTypes" v-model:minimap="minimap" v-model:minimap-sortable="minimapSortable" :add-menu="addMenu" height="calc(100vh - 220px)"></e-block-list>
            <pre v-if="showJson" class="page-block-list__json">{{ json }}</pre>
        </div>
    </div>
</template>

<script lang="ts" setup>
import {computed, ref} from "vue";
import {BlockAddMenu, BlockType, createBlock, createRoot, EBlockCompose, EBlockList} from "@enhavo/ui/block-list";

const colors = {
    text: '#3b82f6',
    media: '#10b981',
    layout: '#f59e0b',
    special: '#8b5cf6',
};

const headingLevels = [
    {value: 'h1', label: 'H1'},
    {value: 'h2', label: 'H2'},
    {value: 'h3', label: 'H3'},
];

const blockTypes: BlockType[] = [
    {
        name: 'headline', label: 'Headline', group: 'Text', color: colors.text,
        description: 'A heading on its own, e.g. the title of the page or above a group of blocks',
        fields: [
            {name: 'title', type: 'text', label: 'Title', placeholder: 'Headline', width: 0.8},
            {name: 'level', type: 'choice', label: 'Level', options: headingLevels, display: 'select', default: 'h2', width: 0.2},
        ],
    },
    {
        name: 'text', label: 'Text', group: 'Text', color: colors.text,
        description: 'Running text without a picture',
        fields: [
            {name: 'text', type: 'wysiwyg', label: 'Text'},
        ],
    },
    {
        name: 'textPicture', label: 'Text | Picture', group: 'Text', color: colors.text,
        description: 'A section with a title, text and a picture that shows what the text is about. The layout sets the side of the picture',
        fields: [
            {name: 'layout', type: 'choice', label: 'Layout', options: [
                {value: 'text', label: 'Text only'},
                {value: 'text-picture', label: 'Text | Picture'},
                {value: 'picture-text', label: 'Picture | Text'},
            ], default: 'text-picture'},
            {name: 'overline', type: 'text', label: 'Overline', description: 'A few words above the title, e.g. the topic', placeholder: 'Placeholder'},
            {name: 'title', type: 'text', label: 'Title', width: 0.8},
            {name: 'level', type: 'choice', label: 'Level', options: headingLevels, display: 'select', default: 'h2', width: 0.2},
            {name: 'text', type: 'wysiwyg', label: 'Text'},
            {name: 'picture', type: 'image', label: 'Picture'},
        ],
    },
    {
        name: 'quote', label: 'Quote', group: 'Text', color: colors.text,
        description: 'A quotation or statement of a person, set off from the text',
        fields: [
            {name: 'quote', type: 'textarea', label: 'Quote', rows: 3},
            {name: 'author', type: 'text', label: 'Author'},
        ],
    },
    {
        name: 'picture', label: 'Picture', group: 'Media', color: colors.media,
        description: 'One picture on its own, e.g. a striking photo between sections. Full width suits wide landscape pictures',
        fields: [
            {name: 'picture', type: 'image', label: 'Picture'},
            {name: 'caption', type: 'text', label: 'Caption'},
            {name: 'fullWidth', type: 'checkbox', label: 'Use the full width of the page'},
        ],
        preview: (data) => data.caption || data.picture?.name || '',
    },
    {
        name: 'gallery', label: 'Gallery', group: 'Media', color: colors.media,
        description: 'Several pictures that belong together, e.g. impressions of an event, a project or a place',
        fields: [
            {name: 'title', type: 'text', label: 'Title'},
            {name: 'images', type: 'gallery', label: 'Pictures', max: 24},
            {name: 'columns', type: 'choice', label: 'Columns', options: [
                {value: '2', label: '2'},
                {value: '3', label: '3'},
                {value: '4', label: '4'},
            ], default: '3'},
        ],
        preview: (data) => data.title || (data.images?.length ? `${data.images.length} pictures` : ''),
    },
    {
        name: 'video', label: 'Video', group: 'Media', color: colors.media,
        description: 'Only when the content contains a YouTube or Vimeo URL',
        fields: [
            {name: 'url', type: 'text', label: 'YouTube or Vimeo URL', placeholder: 'https://'},
            {name: 'autoplay', type: 'checkbox', label: 'Start automatically, without sound'},
        ],
    },
    {
        name: 'twoColumns', label: 'Two columns', group: 'Layout', color: colors.layout,
        description: 'Two short, related or contrasting parts side by side',
        fields: [
            {name: 'columnOne', type: 'list', label: 'Left', width: 0.5, blockTypes: ['headline', 'text', 'quote', 'picture', 'video']},
            {name: 'columnTwo', type: 'list', label: 'Right', width: 0.5, blockTypes: ['headline', 'text', 'quote', 'picture', 'video']},
        ],
    },
    {
        name: 'accordion', label: 'Accordion', group: 'Layout', color: colors.layout,
        description: 'Questions and answers or details readers open on demand',
        fields: [
            {name: 'title', type: 'text', label: 'Title'},
            {name: 'items', type: 'list', label: 'Entries', blockTypes: ['accordionItem']},
        ],
    },
    {
        name: 'accordionItem', label: 'Accordion entry', group: 'Layout', color: colors.layout,
        fields: [
            {name: 'question', type: 'text', label: 'Question'},
            {name: 'answer', type: 'wysiwyg', label: 'Answer'},
        ],
    },
    {
        name: 'newsletter', label: 'Newsletter sign-up', group: 'Special', color: colors.special,
        description: 'Only when the instructions ask for a newsletter sign-up',
        fields: [
            {name: 'title', type: 'text', label: 'Title'},
            {name: 'list', type: 'choice', label: 'List', options: [
                {value: 'weekly', label: 'Weekly news'},
                {value: 'monthly', label: 'Monthly digest'},
                {value: 'events', label: 'Events'},
                {value: 'jobs', label: 'Jobs'},
                {value: 'press', label: 'Press releases'},
            ], display: 'select'},
        ],
    },
];

// Accordion entries only make sense inside an accordion
const rootTypes = blockTypes.filter((type) => type.name !== 'accordionItem').map((type) => type.name);

const byName = Object.fromEntries(blockTypes.map((type) => [type.name, type]));
const block = (name: string, data: Record<string, any> = {}) => createBlock(byName[name], {}, data);

const lorem = '<p>Weit hinten, hinter den Wortbergen, fern der Länder Vokalien und Konsonantien leben die Blindtexte. Abgeschieden wohnen sie in Buchstabhausen an der Küste des Semantik, eines großen Sprachozeans.</p>';
const picture = (color: string, name: string) => ({
    url: `data:image/svg+xml;utf8,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 80"><rect width="120" height="80" fill="${color}"/><circle cx="88" cy="24" r="10" fill="#fff" opacity=".7"/><path d="M0 80 40 38l26 26 16-14 38 30z" fill="#fff" opacity=".5"/></svg>`)}`,
    name,
});

const content = ref(createRoot([
    block('headline', {title: 'Kommt aus Headline', level: 'h1'}),
    block('textPicture', {title: 'Unsere Geschichte', overline: 'Über uns', text: lorem + lorem, picture: picture('#94a3b8', 'team.jpg')}),
    block('text', {text: '<h2>Was wir machen</h2>' + lorem + '<ul><li>Beratung</li><li>Planung</li><li>Umsetzung</li></ul>'}),
    block('twoColumns', {
        columnOne: [block('headline', {title: 'Links'}), block('text', {text: lorem})],
        columnTwo: [block('picture', {caption: 'Rechts ein Bild', picture: picture('#86a8c9', 'office.jpg')}), block('quote', {quote: 'Gute Arbeit braucht Zeit.', author: 'Jemand'})],
    }),
    block('quote', {quote: 'Ein kleines Bächlein namens Duden fließt durch ihren Ort und versorgt sie mit den nötigen Regelialien.', author: 'Blindtext'}),
    block('picture', {caption: 'Galerie', picture: picture('#a3b18a', 'garden.jpg')}),
    block('gallery', {title: 'Impressionen', images: [
        picture('#a3b18a', 'garden.jpg'), picture('#86a8c9', 'office.jpg'), picture('#c9a88a', 'workshop.jpg'),
        picture('#94a3b8', 'team.jpg'), picture('#b5a3c9', 'event.jpg'),
    ]}),
    block('accordion', {
        title: 'Häufige Fragen',
        items: [
            block('accordionItem', {question: 'Wie lange dauert es?', answer: lorem}),
            block('accordionItem', {question: 'Was kostet es?', answer: lorem}),
            block('accordionItem', {question: 'Wo seid ihr?', answer: '<p>In Buchstabhausen.</p>'}),
        ],
    }),
    block('textPicture', {title: 'Bild | Text', layout: 'picture-text', text: lorem, picture: picture('#c9a88a', 'workshop.jpg')}),
    block('video', {url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'}),
    block('headline', {title: 'Kontakt', level: 'h2'}),
    block('text', {text: lorem}),
    block('newsletter', {title: 'Bleib auf dem Laufenden', list: 'monthly'}),
]));

const minimap = ref(true);
const minimapSortable = ref(true);
const showJson = ref(false);
const addMenu = ref<BlockAddMenu>('sketch');
const addMenus: {value: BlockAddMenu, label: string}[] = [
    {value: 'list', label: 'Add menu: list'},
    {value: 'sketch', label: 'Add menu: sketches'},
];

// Image data urls would flood the output
const json = computed(() => JSON.stringify(content.value, (key, value) => key === 'url' && typeof value === 'string' && value.startsWith('data:') ? `${value.slice(0, 30)}…` : value, 2));

function addMany(): void
{
    const names = ['headline', 'text', 'textPicture', 'quote', 'picture'];
    for (let i = 0; i < 20; i++) {
        const name = names[i % names.length];
        content.value.children.push(block(name, {title: `Block ${content.value.children.length + 1}`, text: lorem, quote: 'Noch ein Zitat', caption: `Bild ${i + 1}`}));
    }
}
</script>