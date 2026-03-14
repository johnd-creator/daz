<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    title?: string;
    description?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: '',
    description: '',
});
</script>

<template>
    <div class="space-y-1">
        <h1 class="text-2xl font-bold tracking-tight">{{ title }}</h1>
        <p v-if="description" class="text-sm text-muted-foreground">{{ description }}</p>
    </div>
</template>
