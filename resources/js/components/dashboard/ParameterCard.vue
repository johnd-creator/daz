<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';

interface Props {
    code: string;
    name: string;
    value: number | null;
    unit: string;
    threshold: number;
    waktu?: string | null;
    loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const status = computed(() => {
    if (props.value === null) return 'unknown';

    if (props.value > props.threshold * 2) return 'exceeded';
    if (props.value > props.threshold) return 'warning';
    return 'normal';
});

const statusClass = computed(() => {
    const classes = {
        normal: 'bg-green-500/10 text-green-700 dark:text-green-400 border-green-500/20',
        warning: 'bg-yellow-500/10 text-yellow-700 dark:text-yellow-400 border-yellow-500/20',
        exceeded: 'bg-red-500/10 text-red-700 dark:text-red-400 border-red-500/20',
        unknown: 'bg-gray-500/10 text-gray-700 dark:text-gray-400 border-gray-500/20',
    };

    return classes[status.value];
});

const statusText = computed(() => {
    const texts = {
        normal: 'Normal',
        warning: 'Warning',
        exceeded: 'Exceeded',
        unknown: 'No Data',
    };

    return texts[status.value];
});

const relativeTime = computed(() => {
    if (!props.waktu) return '';

    const time = new Date(props.waktu);
    const now = new Date();
    const diff = Math.floor((now.getTime() - time.getTime()) / 1000);

    if (diff < 60) return `${diff}s ago`;
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    return time.toLocaleDateString();
});
</script>

<template>
    <Card class="hover:shadow-md transition-shadow" :class="status === 'exceeded' ? 'border-red-500/50' : ''">
        <CardContent class="p-4">
            <div v-if="loading" class="space-y-2">
                <Skeleton class="h-4 w-20" />
                <Skeleton class="h-8 w-16" />
                <Skeleton class="h-3 w-24" />
            </div>

            <div v-else class="space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-sm">{{ name }}</h3>
                    <Badge variant="outline" :class="statusClass">
                        {{ statusText }}
                    </Badge>
                </div>

                <div class="flex items-baseline gap-1">
                    <span class="text-2xl font-bold">{{ value ?? '-' }}</span>
                    <span class="text-sm text-muted-foreground">{{ unit }}</span>
                </div>

                <div class="flex items-center justify-between text-xs text-muted-foreground">
                    <span>Threshold: {{ threshold }}</span>
                    <span v-if="waktu">{{ relativeTime }}</span>
                </div>
            </div>
        </CardContent>
    </Card>
</template>