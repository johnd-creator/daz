<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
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
        normal: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-100',
        warning: 'border-amber-500/25 bg-amber-500/10 text-amber-100',
        exceeded: 'border-rose-500/25 bg-rose-500/10 text-rose-100',
        unknown: 'border-slate-500/25 bg-slate-500/10 text-slate-200',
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

const displayValue = computed(() => {
    if (props.value === null) {
        return '-';
    }

    const decimals = props.code === 'Hg' ? 4 : 2;
    return props.value.toFixed(decimals);
});

const thresholdMax = computed(() => {
    const dynamicMax = props.value === null ? props.threshold * 2.5 : Math.max(props.threshold * 2.5, props.value * 1.2);

    return dynamicMax > 0 ? dynamicMax : 1;
});

const valuePercent = computed(() => {
    if (props.value === null) {
        return 0;
    }

    const ratio = (props.value / thresholdMax.value) * 100;
    return Math.min(Math.max(ratio, 0), 100);
});

const thresholdPercent = computed(() => {
    const ratio = (props.threshold / thresholdMax.value) * 100;
    return Math.min(Math.max(ratio, 0), 100);
});

const thresholdBarClass = computed(() => {
    const classes = {
        normal: 'bg-emerald-500',
        warning: 'bg-amber-500',
        exceeded: 'bg-rose-500',
        unknown: 'bg-slate-400',
    };

    return classes[status.value];
});

const thresholdMaxLabel = computed(() => {
    const decimals = props.code === 'Hg' ? 4 : 1;
    return thresholdMax.value.toFixed(decimals);
});
</script>

<template>
    <Card
        class="border-white/8 bg-[linear-gradient(145deg,rgba(27,31,39,0.96),rgba(16,19,25,0.94))] text-slate-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_22px_58px_-42px_rgba(0,0,0,0.95)]"
        :class="status === 'exceeded' ? 'border-rose-500/30' : 'border-white/8'"
    >
        <CardContent class="space-y-3 p-4">
            <div v-if="loading" class="space-y-2">
                <Skeleton class="h-4 w-20" />
                <Skeleton class="h-8 w-16" />
                <Skeleton class="h-2 w-full" />
                <Skeleton class="h-3 w-24" />
            </div>

            <div v-else class="space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold text-slate-100">{{ name }}</h3>
                        <p class="text-[11px] uppercase tracking-[0.16em] text-slate-400">({{ code }})</p>
                    </div>
                    <Badge variant="outline" :class="statusClass">
                        {{ statusText }}
                    </Badge>
                </div>

                <div class="flex items-baseline gap-1">
                    <span class="text-2xl font-bold">{{ displayValue }}</span>
                    <span class="text-sm text-slate-400">{{ unit }}</span>
                </div>

                <div class="space-y-1">
                    <div class="relative h-2 overflow-hidden rounded-full bg-white/8">
                        <div class="h-full rounded-full transition-all duration-300" :class="thresholdBarClass" :style="{ width: `${valuePercent}%` }" />
                        <span
                            class="absolute top-0 h-2 w-0.5 bg-foreground/70"
                            :style="{ left: `${thresholdPercent}%` }"
                        />
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>0</span>
                        <span>Threshold {{ threshold }}</span>
                        <span>{{ thresholdMaxLabel }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400">
                    <span>Threshold: {{ threshold }}</span>
                    <span v-if="waktu">{{ relativeTime }}</span>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
