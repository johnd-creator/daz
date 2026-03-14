<script setup lang="ts">
import { computed } from 'vue';
import { SidebarInset } from '@/components/ui/sidebar';

type Props = {
    variant?: 'header' | 'sidebar';
    surfaceVariant?: 'default' | 'dashboard-premium';
    class?: string;
};

const props = defineProps<Props>();

const className = computed(() => {
    if (props.variant !== 'sidebar') {
        return props.class;
    }

    const surfaceClasses = props.surfaceVariant === 'dashboard-premium'
        ? 'bg-[linear-gradient(180deg,rgba(11,14,19,0.98),rgba(8,11,16,1))] text-slate-100 md:peer-data-[variant=inset]:rounded-[28px] md:peer-data-[variant=inset]:border md:peer-data-[variant=inset]:border-[#2a251d]/80 md:peer-data-[variant=inset]:shadow-[0_42px_100px_-68px_rgba(0,0,0,0.98)]'
        : '';

    return [surfaceClasses, props.class].filter(Boolean).join(' ');
});
</script>

<template>
    <SidebarInset v-if="props.variant === 'sidebar'" :class="className">
        <slot />
    </SidebarInset>
    <main
        v-else
        class="mx-auto flex h-full w-full max-w-7xl flex-1 flex-col gap-4 rounded-xl"
        :class="className"
    >
        <slot />
    </main>
</template>
