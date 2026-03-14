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
    twMerge(clsx('[&_tr:last-child]:border-0', props.class))
);
</script>

<template>
    <tbody v-bind="delegatedProps" :class="classes">
        <slot />
    </tbody>
</template>
