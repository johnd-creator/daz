<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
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
    <AppLayout :breadcrumbs="breadcrumbs" :chrome-variant="chromeVariant">
        <slot />
    </AppLayout>
</template>
