<script setup lang="ts">
import { type HTMLAttributes, computed } from 'vue';
import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

const props = withDefaults(
    defineProps<{
        class?: HTMLAttributes['class'];
        modelValue?: string;
    }>(),
    {
        class: '',
        modelValue: '',
    }
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const delegatedProps = computed(() => {
    const { class: _, modelValue: __, ...delegated } = props;

    return delegated;
});

const classes = computed(() =>
    twMerge(
        clsx(
            'flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-base ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm',
            props.class
        )
    )
);

const onInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    emit('update:modelValue', target.value);
};
</script>

<template>
    <textarea
        v-bind="delegatedProps"
        :class="classes"
        :value="modelValue"
        @input="onInput"
    />
</template>
