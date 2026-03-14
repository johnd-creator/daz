<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent } from '@/components/ui/card';

interface Props {
    title: string;
    value: number | string;
    subtitle?: string;
    icon?: string;
    color?: 'blue' | 'green' | 'yellow' | 'red' | 'purple' | 'orange';
    trend?: number;
}

const props = withDefaults(defineProps<Props>(), {
    color: 'blue',
});

const colorClasses = computed(() => {
    const colors = {
        blue: 'bg-blue-500/10 text-blue-700 dark:text-blue-400',
        green: 'bg-green-500/10 text-green-700 dark:text-green-400',
        yellow: 'bg-yellow-500/10 text-yellow-700 dark:text-yellow-400',
        red: 'bg-red-500/10 text-red-700 dark:text-red-400',
        purple: 'bg-purple-500/10 text-purple-700 dark:text-purple-400',
        orange: 'bg-orange-500/10 text-orange-700 dark:text-orange-400',
    };

    return colors[props.color];
});

const trendClass = computed(() => {
    if (!props.trend) return '';
    return props.trend > 0 ? 'text-green-600' : 'text-red-600';
});

const trendIcon = computed(() => {
    if (!props.trend) return '';
    return props.trend > 0 ? '↑' : '↓';
});
</script>

<template>
    <Card class="hover:shadow-md transition-shadow">
        <CardContent class="p-6">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <p class="text-sm font-medium text-muted-foreground">{{ title }}</p>
                    <p class="text-3xl font-bold mt-2">{{ value }}</p>
                    <p v-if="subtitle" class="text-sm text-muted-foreground mt-1">{{ subtitle }}</p>
                    <p v-if="trend !== undefined" class="text-sm mt-2" :class="trendClass">
                        {{ trendIcon }} {{ Math.abs(trend) }}%
                    </p>
                </div>
                <div v-if="icon" class="h-12 w-12 rounded-full flex items-center justify-center" :class="colorClasses">
                    <span class="text-2xl">{{ icon }}</span>
                </div>
            </div>
        </CardContent>
    </Card>
</template>