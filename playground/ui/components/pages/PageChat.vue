<template>
    <div class="page-chat is-enhavo-default-layout">
        <header class="page-chat__top e-grid-element" style="--grid-area:top;">
            <e-top-bar :title="title" @toggleMenu="sidebar = !sidebar"></e-top-bar>
        </header>

        <aside class="page-chat__left e-grid-element" :class="{collapsed: !sidebar}" style="--grid-area:left;">
            <e-chat-history @change="title = $event?.label"></e-chat-history>
            <e-user-account :user="'Johannes'"></e-user-account>
        </aside>

        <main class="e-grid-element" style="--grid-area:main;">
            <e-chat></e-chat>
        </main>

        <section class="page-chat__right e-grid-element" style="--grid-area:right;">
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

/** Label of the active chat, reported by e-chat-history */
const title = ref<string>();

</script>
