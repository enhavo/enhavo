<template>
    <div class="page-chat e-frameset">
        <header class="page-chat__top e-frameset-frame is-top">
            <e-top-bar :title="title" @toggleMenu="sidebar = !sidebar" @togglePreview="preview = !preview"></e-top-bar>
        </header>

        <aside class="page-chat__left e-frameset-frame is-left" :class="{'is-collapsed': !sidebar}">
            <e-chat-history @change="title = $event?.label"></e-chat-history>
            <e-user-account :user="'Johannes'"></e-user-account>
        </aside>

        <main class="e-frameset-frame is-main">
            <e-chat></e-chat>
        </main>

        <section v-if="preview" class="page-chat__right e-frameset-frame is-right">
            <e-preview></e-preview>
        </section>
    </div>
</template>

<script lang="ts" setup>
import {ref} from "vue";
import EChat from "../basic/EChat.vue";
import EPreview from "../basic/EPreview.vue";
import EChatHistory from "../basic/EChatHistory.vue";
import EUserAccount from "../basic/EUserAccount.vue";
import ETopBar from "../basic/ETopBar.vue";

const sidebar = ref(true);
const preview = ref(true);

/** Label of the active chat, reported by e-chat-history */
const title = ref<string>();

</script>
