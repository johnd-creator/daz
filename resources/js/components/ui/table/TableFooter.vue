<script setup lang="ts">
import { type HTMLAttributes, computed } from 'vue';
import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

const props = withDefaults(
    defineProps<{
        class?: HTMLAttributes['class'];
    }>(),
    {
        class: '',
    }
);

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;

    return delegated;
});

const classes = computed(() =>
    twMerge(clsx('border-t bg-muted/50 font-medium [&>tr]:last:border-b-0', props.class))
);
</script>

<template>
    <tfoot v-bind="delegatedProps" :class="classes">
        <slot />
    </tfoot>
</template>
