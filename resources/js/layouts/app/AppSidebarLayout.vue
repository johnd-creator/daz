<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    chromeVariant?: 'default' | 'dashboard-premium';
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    chromeVariant: 'default',
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" :surface-variant="chromeVariant" class="overflow-x-hidden">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" :surface-variant="chromeVariant" />
            <slot />
        </AppContent>
    </AppShell>
</template>
