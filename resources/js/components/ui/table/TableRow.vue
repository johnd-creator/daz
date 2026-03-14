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
    twMerge(clsx('border-b transition-colors hover:bg-muted/50 data-[state=selected]:bg-muted', props.class))
);
</script>

<template>
    <tr v-bind="delegatedProps" :class="classes">
        <slot />
    </tr>
</template>
