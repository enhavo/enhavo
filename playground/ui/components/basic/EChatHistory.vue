<template>
    <div class="e-chat-history">
        <div class="actions">
            <button type="button" class="e-button is-neutral has-icon" v-if="allowCreate"><span class="icon">+</span><span class="label">New chat</span></button>
            <button type="button" class="e-button is-neutral has-icon"><span class="icon e-icon e-icon-search"></span><span class="label">Search chats</span></button>
        </div>
        <e-link-list v-model="activeId" :groups="history"></e-link-list>
    </div>
</template>

<script lang="ts" setup>
import {computed, ref, watch} from "vue";
import ELinkList, {type ListItem} from "./ELinkList.vue";

withDefaults(defineProps<{
    allowCreate?: boolean,
}>(), {
    allowCreate: true,
});

const emit = defineEmits<{
    /** The active chat changed, also sent once at the start */
    (event: 'change', chat: ListItem | undefined): void,
}>();

const activeId = ref(1);
const history = [
    {label: 'Today', items: [
            {id: 1, label: '5 Artikel über Hunde'},
            {id: 2, label: 'Titel für Startseite kürzen'},
        ]},
    {label: 'Yesterday', items: [
            {id: 3, label: 'SEO-Texte für Kategorie Ratgeber'},
            {id: 4, label: 'Übersetzung Impressum EN'},
        ]},
    {label: 'Last 7 days', items: [
            {id: 5, label: 'Newsletter Oktober entwerfen'},
            {id: 6, label: 'Bildbeschreibungen Galerie'},
            {id: 7, label: 'Redirects nach Relaunch prüfen'},
        ]},
];

const active = computed(() => history.flatMap((group) => group.items).find((chat) => chat.id === activeId.value));

watch(active, (chat) => emit('change', chat), {immediate: true});
</script>