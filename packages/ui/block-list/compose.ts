/**
 * Arranging text and pictures into blocks with an AI: Claude or another LLM with an OpenAI compatible API.
 *
 * The browser sends a ComposeRequest to a server endpoint, the server builds the request
 * with buildComposeParams() (Claude) or buildComposeChatParams() (OpenAI compatible) and returns the parsed ComposeResult,
 * the browser turns it into blocks with composeToNodes() of composeNodes.ts.
 *
 * Only type imports in here: the server imports this file too.
 */
import type {BlockType} from "./types";

export interface ComposeField
{
    name: string;
    type: string;
    label?: string;
    description?: string;
    options?: {value: string, label: string}[];
    blockTypes?: string[];
    max?: number;
}

export interface ComposeBlockType
{
    name: string;
    label: string;
    group?: string;
    description?: string;
    fields: ComposeField[];
}

export interface ComposeImage
{
    name: string;
    /** image/jpeg, image/png, image/gif or image/webp */
    mediaType: string;
    /** Base64 without the data url prefix */
    data: string;
}

export interface ComposeRequest
{
    text: string;
    prompt: string;
    allowRewrite: boolean;
    model: string;
    blockTypes: ComposeBlockType[];
    /** Allowed types on the top level, empty: all */
    rootTypes: string[];
    /** Numbered from 1 in the order of this array */
    images: ComposeImage[];
}

export interface ComposedField
{
    name: string;
    /** Always a string, see the format of the field type in the prompt */
    value: string;
}

export interface ComposedList
{
    name: string;
    blocks: ComposedBlock[];
}

export interface ComposedBlock
{
    type: string;
    fields: ComposedField[];
    /** Only for block types with list fields */
    lists?: ComposedList[];
}

export interface ComposeResult
{
    blocks: ComposedBlock[];
    /** Why the blocks are arranged as they are */
    notes: string;
    /** Pictures that would fit the content, e.g. when only text was given */
    suggestions: string[];
}

export interface ComposeResponse
{
    result: ComposeResult;
    model: string;
}

/** Lists inside lists inside lists are not offered, the schema must not be recursive */
const maxDepth = 3;

export interface ComposeModel
{
    value: string;
    label: string;
    /** anthropic: Messages API, openai: OpenAI compatible chat completions */
    provider: 'anthropic' | 'openai';
    /** The model sees the pictures, otherwise it only gets their file names */
    vision: boolean;
}

export const composeModels: ComposeModel[] = [
    {value: 'claude-opus-5-5', label: 'Opus 5.5', provider: 'anthropic', vision: true},
    {value: 'claude-sonnet-5-5', label: 'Sonnet 5.5', provider: 'anthropic', vision: true},
    {value: 'wai', label: 'WAI', provider: 'openai', vision: false},
];

/** The block types without functions, to send them to the server */
export function serializeBlockTypes(types: BlockType[]): ComposeBlockType[]
{
    return types.map((type) => ({
        name: type.name,
        label: type.label,
        group: type.group,
        description: type.description,
        fields: type.fields.map((field) => ({
            name: field.name,
            type: field.type,
            label: field.label,
            description: field.description,
            options: field.options,
            blockTypes: field.blockTypes,
            max: field.max,
        })),
    }));
}

/**
 * JSON schema of the answer. It is the same for all block types, so that its grammar stays small:
 * which fields and blocks a type has, the prompt says (see describeBlockTypes).
 * Lists are nested up to maxDepth, the schema must not be recursive.
 */
export function buildComposeSchema(types: ComposeBlockType[], rootTypes: string[]): Record<string, any>
{
    const names = types.map((type) => type.name);
    const field = {
        type: 'object',
        properties: {name: {type: 'string'}, value: {type: 'string'}},
        required: ['name', 'value'],
        additionalProperties: false,
    };

    const defs: Record<string, any> = {};
    for (let depth = maxDepth - 1; depth >= 0; depth--) {
        const properties: Record<string, any> = {
            type: {type: 'string', enum: depth === 0 && rootTypes.length ? rootTypes : names},
            fields: {type: 'array', items: {$ref: '#/$defs/field'}},
        };
        if (depth < maxDepth - 1) {
            properties.lists = {type: 'array', items: {
                type: 'object',
                properties: {name: {type: 'string'}, blocks: {type: 'array', items: {$ref: `#/$defs/block${depth + 1}`}}},
                required: ['name', 'blocks'],
                additionalProperties: false,
            }};
        }
        defs[`block${depth}`] = {type: 'object', properties, required: Object.keys(properties), additionalProperties: false};
    }
    defs.field = field;

    return {
        type: 'object',
        properties: {
            blocks: {type: 'array', items: {$ref: '#/$defs/block0'}},
            notes: {type: 'string'},
            suggestions: {type: 'array', items: {type: 'string'}},
        },
        required: ['blocks', 'notes', 'suggestions'],
        additionalProperties: false,
        $defs: defs,
    };
}

/** How a value of each field type is written */
const fieldFormats: Record<string, string> = {
    text: 'plain text',
    textarea: 'plain text, line breaks allowed',
    wysiwyg: 'HTML with p, h2, h3, h4, ul, ol, li, strong, em, a',
    choice: 'one of the option values',
    checkbox: '"true" or "false"',
    image: 'the number of one picture, e.g. "3"',
    gallery: 'numbers of pictures separated by commas, e.g. "1, 4, 5"',
};

/** The block types as text for the prompt */
export function describeBlockTypes(types: ComposeBlockType[], rootTypes: string[]): string
{
    const lines: string[] = [];
    for (const type of types) {
        lines.push(`### ${type.name} (${type.label})`);
        if (type.description) {
            lines.push(type.description);
        }
        for (const field of type.fields) {
            const about = [field.label, field.description].filter(Boolean).join(': ');
            if (field.type === 'list') {
                const allowed = field.blockTypes?.length ? field.blockTypes.join(', ') : 'all';
                lines.push(`- list "${field.name}"${about ? ` (${about})` : ''}: blocks of the types ${allowed}`);
            } else if (fieldFormats[field.type]) {
                let format = fieldFormats[field.type];
                if (field.type === 'choice' && field.options?.length) {
                    format += ': ' + field.options.map((option) => `"${option.value}" (${option.label})`).join(', ');
                }
                if (field.type === 'gallery' && field.max) {
                    format += `, at most ${field.max}`;
                }
                lines.push(`- field "${field.name}"${about ? ` (${about})` : ''}: ${format}`);
            }
        }
        lines.push('');
    }
    const top = rootTypes.length ? rootTypes.join(', ') : 'all';
    return `Block types allowed on the top level: ${top}\n\n${lines.join('\n')}`;
}

export function buildComposeSystem(request: ComposeRequest, vision = true): string
{
    const text = request.allowRewrite
        ? `You may rephrase, shorten, restructure and complete the text, and write headlines, overlines and captions, as long as the meaning stays true to the content. Keep the language of the content.`
        : `Keep the wording of the content exactly: do not rephrase, shorten, translate, add or drop sentences. You may split it into blocks, put lines that read as headings into headline or title fields, mark up lists as HTML lists and put quotations into quote blocks. Leave out fields the content has nothing for, e.g. an overline or a caption: do not write new text.`;

    return `You arrange content for a web page that is built from blocks. You receive the text of the page, numbered pictures and the block types below. Answer with the blocks of the page from top to bottom.

Answer format:
- Each block has its type, its fields as name and value, and, for block types with lists, its lists as name and blocks.
- Use only the field and list names of the block type. Values are always strings in the format given for the field. Leave out fields you have no value for; they get their default.
- Blocks in a list must be of a type the list allows.

Text:
${text}

Pictures:
- ${vision ? 'Look at each picture.' : 'You can not see the pictures, judge them by their file names.'} Put a picture next to a text section only if it shows what that section is about.
- Pictures that belong together, show the same topic or give impressions of something, go into a gallery, especially when the text talks about impressions, events, projects or places.
- A single striking picture that fits no particular section can stand alone between sections.
- Use each picture at most once. Use every picture if there is a sensible place for it; if one fits nowhere, leave it out and say so in the notes.

Layout:
- Follow the descriptions of the block types.
- Prefer a clear, varied rhythm: e.g. alternate the side of the picture in text and picture blocks, do not stack many blocks of the same kind.
- Do not invent URLs, contact data or facts. Leave out blocks that need data the content does not give (e.g. a video without a URL), unless the instructions ask for them.

Instructions of the user, if any, come first for the layout. They do not lift the rule on the text above; if they ask for something that rule forbids, follow the rule and say so in the notes.

Notes: one to three sentences on why the content is arranged like this. Suggestions: pictures that would make the page better and where they would go, e.g. when the content comes without pictures or a section would profit from one; none if the pictures given are enough. Write both in the language of the content.

## Block types

${describeBlockTypes(request.blockTypes, request.rootTypes)}`;
}

/** Example of the answer, for models that get no JSON schema */
const answerExample = {
    blocks: [
        {type: 'headline', fields: [{name: 'title', value: 'A heading'}], lists: []},
        {type: 'twoColumns', fields: [], lists: [{name: 'columnOne', blocks: [{type: 'text', fields: [{name: 'text', value: '<p>…</p>'}], lists: []}]}]},
    ],
    notes: '…',
    suggestions: ['…'],
};

/**
 * Request body for an OpenAI compatible chat completions API (e.g. DeepSeek).
 * Without vision the pictures are described by number and file name only.
 */
export function buildComposeChatParams(request: ComposeRequest, model: string)
{
    const pictures = request.images.length
        ? 'Pictures:\n' + request.images.map((image, index) => `Picture ${index + 1}: ${image.name}`).join('\n')
        : 'No pictures were uploaded: leave out picture fields and do not use galleries.';
    const user = [
        pictures,
        `<content>\n${request.text.trim()}\n</content>`,
        request.prompt.trim() ? `<instructions>\n${request.prompt.trim()}\n</instructions>` : '',
    ].filter(Boolean).join('\n\n');

    const format = `## Answer as JSON

Answer with one JSON object and nothing else. It has the keys blocks, notes and suggestions. Block types other than the ones above are not allowed, the field and list names must be the ones of the block type, every value is a string. The shape, with made-up example blocks:
${JSON.stringify(answerExample, null, 2)}`;

    return {
        model,
        max_tokens: 8192,
        response_format: {type: 'json_object'},
        messages: [
            {role: 'system', content: buildComposeSystem(request, false) + '\n\n' + format},
            {role: 'user', content: user},
        ],
    };
}

/** Parses an answer that should be JSON, also when it comes in a code fence */
export function parseComposeAnswer(text: string): ComposeResult
{
    const json = text.trim().replace(/^```(?:json)?\s*/i, '').replace(/\s*```$/, '');
    const result = JSON.parse(json);
    if (!result || !Array.isArray(result.blocks)) {
        throw new Error('The answer contains no blocks');
    }
    return {blocks: result.blocks, notes: typeof result.notes === 'string' ? result.notes : '', suggestions: Array.isArray(result.suggestions) ? result.suggestions.filter((item: any) => typeof item === 'string') : []};
}

/** Request body for the Messages API, without model specific beta options */
export function buildComposeParams(request: ComposeRequest)
{
    const content: any[] = [];

    request.images.forEach((image, index) => {
        content.push({type: 'text', text: `Picture ${index + 1}: ${image.name}`});
        content.push({type: 'image', source: {type: 'base64', media_type: image.mediaType, data: image.data}});
    });

    content.push({type: 'text', text: `<content>\n${request.text.trim()}\n</content>`});
    if (request.prompt.trim()) {
        content.push({type: 'text', text: `<instructions>\n${request.prompt.trim()}\n</instructions>`});
    }
    if (!request.images.length) {
        content.push({type: 'text', text: 'No pictures were uploaded: leave out picture fields and do not use galleries.'});
    }

    return {
        model: request.model,
        max_tokens: 32000,
        system: buildComposeSystem(request),
        messages: [{role: 'user' as const, content}],
        output_config: {
            effort: 'high' as const,
            format: {type: 'json_schema' as const, schema: buildComposeSchema(request.blockTypes, request.rootTypes)},
        },
    };
}
