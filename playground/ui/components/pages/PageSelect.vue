<template>
    <div class="page-select">
        <h1>Select</h1>

        <div class="e-form-rows">
            <div class="e-form-row">
                <label for="country">Single</label>
                <e-select ref="single" id="country" v-model="country" :options="countryOptions" :config="singleConfig" class="test123"></e-select>
                <p>
                    Value: <code>{{ country || '–' }}</code>
                    <button type="button" @click="country = 'Japan'">Set Japan by v-model</button>
                    <button type="button" @click="single?.api?.open()">Open by api</button>
                </p>
            </div>

            <div class="e-form-row">
                <label for="fruits">Multiple</label>
                <e-select id="fruits" v-model="fruits" :options="fruitOptions" :config="multipleConfig" multiple></e-select>
                <p>Value: <code>{{ fruits.join(', ') || '–' }}</code></p>
            </div>

            <div class="e-form-row">
                <label for="articles">Ajax with paging</label>
                <e-select id="articles" v-model="articles" :options="articleOptions" :config="ajaxConfig" :plugins="ajaxPlugins" multiple></e-select>
                <p>
                    Value: <code>{{ articles.join(', ') || '–' }}</code>
                    <label><input type="checkbox" v-model="fail"> Let requests fail</label>
                </p>
            </div>

            <div class="e-form-row">
                <label for="status">Without search</label>
                <e-select id="status" v-model="status" :options="statusOptions" :config="plainConfig"></e-select>
            </div>

            <div class="e-form-row">
                <label for="disabled">Disabled</label>
                <e-select id="disabled" model-value="1" :options="disabledOptions" disabled></e-select>
            </div>
        </div>
    </div>
</template>

<script lang="ts" setup>
import {ref} from "vue";
import {Ajax, ESelect, SelectItem, SelectOptionsInput, SelectPlugin, SelectQuery} from "@enhavo/ui/select";

const continents = {
    Europe: ['Austria', 'France', 'Germany', 'Norway', 'Spain', 'Türkiye'],
    Asia: ['India', 'Japan', 'South Korea', 'Vietnam'],
    America: ['Argentina', 'Brazil', 'Canada', 'Mexico'],
};
const fruitChoices = ['Apple', 'Banana', 'Cherry', 'Grape', 'Kiwi', 'Lemon', 'Mango', 'Orange', 'Peach', 'Pear'];

const countryOptions: SelectItem[] = Object.entries(continents).flatMap(([continent, countries]) =>
    countries.map((name) => ({id: name, text: name, group: continent, disabled: name === 'Norway'}))
);
const fruitOptions: SelectItem[] = fruitChoices.map((fruit) => ({id: fruit, text: fruit}));
const articleOptions: SelectItem[] = [{id: '3', text: 'Article 3'}];
const statusOptions: SelectItem[] = [
    {id: 'draft', text: 'Draft'},
    {id: 'review', text: 'In review'},
    {id: 'published', text: 'Published'},
];
const disabledOptions: SelectItem[] = [{id: '1', text: 'Not changeable'}];

const country = ref('');
const fruits = ref(['Banana', 'Mango']);
const articles = ref(['3']);
const status = ref('draft');
const fail = ref(false);

const single = ref<InstanceType<typeof ESelect>>();

const singleConfig: SelectOptionsInput = {placeholder: 'Choose a country', clearable: true};
const multipleConfig: SelectOptionsInput = {placeholder: 'Choose fruits', clearable: true};
const ajaxConfig: SelectOptionsInput = {placeholder: 'Search articles'};
const ajaxPlugins: SelectPlugin[] = [
    // Use `url` instead of `request` with a real endpoint
    Ajax({request: requestArticles, cache: false}),
];
const plainConfig: SelectOptionsInput = {search: false};

async function requestArticles({term, page}: SelectQuery)
{
    await new Promise((resolve) => setTimeout(resolve, 400));
    if (fail.value) {
        throw new Error('Request failed');
    }

    const perPage = 15;
    const matches = Array.from({length: 100}, (_, i) => ({id: i + 1, text: `Article ${i + 1}`}))
        .filter((article) => article.text.toLowerCase().includes(term.toLowerCase()));

    return {
        results: matches.slice((page - 1) * perPage, page * perPage),
        more: matches.length > page * perPage,
    };
}
</script>
