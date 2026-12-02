<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import WarhammerAppSidebar from '@/components/WarhammerAppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import ToolsSidebar from '@/components/ToolsSidebar.vue';
import type { BreadcrumbItemType } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const currentUrl = computed(() => new URL(page.url, window.location.origin));
const isWarhammerMode = computed(() => currentUrl.value.pathname.startsWith('/warhammer'));
const isToolsMode = computed(() => currentUrl.value.pathname.startsWith('/tools'));
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar v-if="!isWarhammerMode && !isToolsMode" />
        <WarhammerAppSidebar v-if="isWarhammerMode" />
        <ToolsSidebar v-if="isToolsMode" />
        <AppContent variant="sidebar">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
    </AppShell>
</template>
