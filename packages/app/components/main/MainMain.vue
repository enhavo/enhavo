<template>
    <div class="e-app">
        <div class="e-toolbar">
            <div class="toolbar-brand">Brand</div>
            <div class="toolbar-toggle"></div>
            <div class="toolbar-left">
                <!-- Breadcrumb -->
                <div class="e-breadcrumb">
                    <div class="breadcrumb-path"></div>
                    <div class="breadcrumb-divider"></div>
                    <div class="breadcrumb-path"></div>
                </div>
            </div>
            <div class="toolbar-right">
                <button class="toolbar-btn">Translate <i class="e-icon e-icon-zoom_out_map"></i></button>
                <button class="toolbar-btn">Magic <i class="icon-3d_rotation"></i></button>
                <div class="toolbar-divider"></div>
                <button class="toolbar-btn">DE <i class="e-icon"></i></button>
                <div class="toolbar-divider"></div>
                <button class="toolbar-btn">Settings <i class="e-icon"></i></button>
                <button class="toolbar-btn">Johannes <i class="e-icon"></i></button>
            </div>
        </div>

        <div class="e-menubar">
            <div class="menubar-main">
                <div class="menu-item-list" v-if="menuManager && menuManager.menuItems">
                    <template v-for="item in menuManager.menuItems" :key="item.key">
                        <div v-if="item.component === 'e-menu-item-list'" class="e-menu-item-list">
                            <div :class="['menu-item', {'is-active': item.isActive()}]" @click="item.open()">{{ item.label }}</div>
                            <div :class="['menu-item-list-container', {'is-expanded': item.expanded}]">
                                <a v-for="child in item.children" :key="child.key" :href="child.url"
                                   :class="['e-menu-item', {'is-active': child.isActive()}]"
                                   @click.prevent="child.open()">{{ child.label }}</a>
                            </div>
                        </div>
                        <a v-else :href="item.url"
                           :class="['e-menu-item', {'is-active': item.isActive()}]"
                           @click.prevent="item.open()">{{ item.label }}</a>
                    </template>
                </div>
            </div>
            <div class="menu-bottom"></div>
        </div>

        <div class="e-frames">
            <RouterView />
        </div>
    </div>
</template>

<script setup lang="ts">
import { useAsyncService, useWhenReady } from "@enhavo/framework/composables/service"
import { MainManager } from "@enhavo/app/manager/MainManager"
import { MenuManager } from "@enhavo/app/menu/MenuManager"

const mainManager = useAsyncService<MainManager>('mainManager')
const menuManager = useAsyncService<MenuManager>('menuManager')

useWhenReady([mainManager], (mainManager) => {
    mainManager.load()
})
</script>
