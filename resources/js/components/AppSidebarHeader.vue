<script setup lang="ts">
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        surfaceVariant?: 'default' | 'dashboard-premium';
    }>(),
    {
        breadcrumbs: () => [],
        surfaceVariant: 'default',
    },
);

const headerClasses = computed(() => {
    if (props.surfaceVariant === 'dashboard-premium') {
        return 'sticky top-0 z-20 h-[72px] border-b border-[#2b261e]/80 bg-[linear-gradient(180deg,rgba(18,22,28,0.92),rgba(11,14,19,0.78))] px-5 backdrop-blur-xl md:px-5';
    }

    return 'h-16 border-b border-sidebar-border/70 px-6 md:px-4';
});

const triggerClasses = computed(() => {
    if (props.surfaceVariant === 'dashboard-premium') {
        return '-ml-1 rounded-xl border border-white/8 bg-white/[0.03] text-slate-300 shadow-[inset_0_1px_0_rgba(255,255,255,0.04)] hover:bg-white/[0.06] hover:text-slate-100';
    }

    return '-ml-1';
});
</script>

<template>
    <header
        class="flex shrink-0 items-center gap-3 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12"
        :class="headerClasses"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger :class="triggerClasses" />
            <template v-if="props.breadcrumbs && props.breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="props.breadcrumbs" :tone="props.surfaceVariant" />
            </template>
        </div>
    </header>
</template>
