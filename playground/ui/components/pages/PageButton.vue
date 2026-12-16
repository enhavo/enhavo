<template>
    <div class="page-button">
        <h1>Button</h1>

        <h2>Variants</h2>
        <div class="page-button__row">
            <button type="button" class="e-button">Default</button>
            <button v-for="variant in variants" :key="variant.class" type="button" class="e-button" :class="variant.class">{{ variant.label }}</button>
        </div>

        <h2>With icon</h2>
        <div v-for="variant in variants" :key="variant.class" class="page-button__row">
            <button v-for="action in actions" :key="action.icon" type="button" class="e-button has-icon" :class="variant.class">
                <span class="icon e-icon" :class="`e-icon-${action.icon}`" aria-hidden="true"></span>
                <span class="label">{{ action.label }}</span>
            </button>
        </div>

        <h2>Icon after the label</h2>
        <div class="page-button__row">
            <button v-for="variant in variants" :key="variant.class" type="button" class="e-button has-icon" :class="variant.class">
                <span class="label">Next</span>
                <span class="icon e-icon e-icon-arrow_forward" aria-hidden="true"></span>
            </button>
        </div>

        <h2>Round</h2>
        <div v-for="variant in variants" :key="variant.class" class="page-button__row">
            <button v-for="action in actions" :key="action.icon" type="button" class="e-button is-round" :class="variant.class" :title="action.label" :aria-label="action.label">
                <span class="icon e-icon" :class="`e-icon-${action.icon}`" aria-hidden="true"></span>
            </button>
        </div>

        <h2>Round and small</h2>
        <div v-for="variant in variants" :key="variant.class" class="page-button__row">
            <button v-for="action in actions" :key="action.icon" type="button" class="e-button is-round is-small" :class="variant.class" :title="action.label" :aria-label="action.label">
                <span class="icon e-icon" :class="`e-icon-${action.icon}`" aria-hidden="true"></span>
            </button>
        </div>

        <h2>Disabled</h2>
        <div class="page-button__row">
            <button v-for="variant in variants" :key="variant.class" type="button" class="e-button is-disabled has-icon" :class="variant.class" disabled>
                <span class="icon e-icon e-icon-save" aria-hidden="true"></span>
                <span class="label">{{ variant.label }}</span>
            </button>
        </div>
    </div>
</template>

<script lang="ts" setup>
const variants = [
    {class: 'is-primary', label: 'Primary'},
    {class: 'is-secondary', label: 'Secondary'},
    {class: 'is-neutral', label: 'Neutral'},
];

/** Icons are the file names in packages/ui/icon/icons */
const actions = [
    {icon: 'add', label: 'Add'},
    {icon: 'edit', label: 'Edit'},
    {icon: 'save', label: 'Save'},
    {icon: 'search', label: 'Search'},
    {icon: 'delete', label: 'Delete'},
];
</script>

<style lang="scss">
.page-button {
  h2 {margin:32px 0 12px;font-size:1.4rem;}
}
.page-button__row {display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:12px;}
</style>
