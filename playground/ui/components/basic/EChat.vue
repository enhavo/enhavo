<template>
    <div class="e-chat">
        <div class="messages">
            <div class="message is-user">
                Erstelle 5 Artikel über Hunde für die Kategorie „Ratgeber“. Deutsch, ca. 400 Wörter, jeweils mit Teaser und SEO-Titel.
            </div>
            <div class="message">
                <p>Ich habe 5 Artikel als Entwurf angelegt:</p>
                <ul class="items">
                    <li v-for="article in dummyArticles" :key="article">
                        <span>{{ article }}</span>
                        <a href="#" @click.prevent>Open</a>
                    </li>
                </ul>
                <p>Noch nichts ist veröffentlicht. Soll ich auch Teaserbilder erzeugen?</p>
                <div class="chips">
                    <button v-for="action in dummyActions" :key="action" type="button" class="e-chip is-neutral">{{ action }}</button>
                </div>
            </div>
        </div>
        <form class="prompt" @submit.prevent>
            <textarea v-model="prompt" rows="3" placeholder="Frag etwas oder beschreibe eine Aufgabe..."></textarea>
            <div class="prompt-bar">
                <button type="button" title="Attach">📎</button>
                <button type="button" title="Dictate">🎤</button>
                <span class="spacer"></span>
                <e-select :options="[{id:1, text:'Opus'},{id:2, text:'Sonnet'}]" :model-value="1" :config="{search:false}"></e-select>
                <button type="submit" class="is-primary" title="Send">↑</button>
            </div>
        </form>
    </div>
</template>

<script lang="ts" setup>
import {Ajax, ESelect, SelectItem, SelectOptionsInput, SelectPlugin, SelectQuery} from "@enhavo/ui/select";

const dummyArticles = [
    'Die richtige Ernährung für Hunde jedes Alters',
    'Gassi gehen bei Hitze: So schützt du deinen Hund',
    'Welpenerziehung: Die ersten acht Wochen',
    'Hunderassen für Familien mit Kindern',
    'Hund im Büro: Tipps für den Arbeitsalltag',
];

const dummyActions = ['Bilder erzeugen', 'Ins Englische übersetzen', 'Alle veröffentlichen'];

</script>