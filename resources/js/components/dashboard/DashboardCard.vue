<script setup lang="ts">
import { computed } from 'vue';
import type { Component } from 'vue';
import { Card, CardContent } from '@/components/ui/card';
import type {
    DashboardCardVariant,
    DashboardMetricVariant,
    DashboardPriorityLevel,
    DashboardSurfaceVariant,
} from '@/types/dashboard';

interface Props {
    title: string;
    value: number | string;
    secondaryValue?: string;
    helperText?: string;
    subtitle?: string;
    icon?: Component;
    priorityLevel?: DashboardPriorityLevel;
    cardVariant?: DashboardCardVariant;
    surfaceVariant?: DashboardSurfaceVariant;
    metricVariant?: DashboardMetricVariant;
    statusLabel?: string;
}

const props = withDefaults(defineProps<Props>(), {
    priorityLevel: 'normal',
    cardVariant: 'compact',
    surfaceVariant: 'instrument',
    metricVariant: 'default',
});

const priorityLabel = computed(() => {
    if (props.statusLabel) {
        return props.statusLabel;
    }

    const labels: Record<DashboardPriorityLevel, string> = {
        critical: 'Critical',
        warning: 'Warning',
        normal: 'Normal',
    };

    return labels[props.priorityLevel];
});

const cardClasses = computed(() => {
    const classes: Record<DashboardPriorityLevel, string> = {
        critical: 'border-rose-500/28 bg-[linear-gradient(145deg,rgba(46,22,30,0.96),rgba(22,17,21,0.94))] text-slate-100',
        warning: 'border-amber-500/28 bg-[linear-gradient(145deg,rgba(56,42,22,0.96),rgba(24,19,14,0.94))] text-slate-100',
        normal: 'border-white/10 bg-[linear-gradient(145deg,rgba(34,39,47,0.96),rgba(18,21,27,0.94))] text-slate-100',
    };

    return classes[props.priorityLevel];
});

const iconClasses = computed(() => {
    const classes: Record<DashboardPriorityLevel, string> = {
        critical: 'border-rose-500/30 bg-rose-500/12 text-rose-200',
        warning: 'border-amber-500/30 bg-amber-500/12 text-amber-100',
        normal: 'border-[#d5a26a]/30 bg-[#c08a52]/10 text-[#f2d5b0]',
    };

    return classes[props.priorityLevel];
});

const statusClasses = computed(() => {
    const classes: Record<DashboardPriorityLevel, string> = {
        critical: 'border-rose-500/30 bg-rose-500/10 text-rose-100',
        warning: 'border-amber-500/30 bg-amber-500/10 text-amber-100',
        normal: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-100',
    };

    return classes[props.priorityLevel];
});

const contentClasses = computed(() => {
    if (props.metricVariant === 'top-metric') {
        return 'flex h-full min-h-[152px] flex-col justify-between gap-3 p-4';
    }

    return props.cardVariant === 'expanded'
        ? 'flex h-full flex-col justify-between gap-4 p-5'
        : 'flex h-full min-h-[156px] flex-col justify-between gap-4 p-4';
});
</script>

<template>
    <Card
        class="h-full overflow-hidden transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_24px_70px_-46px_rgba(0,0,0,0.92)]"
        :class="[cardClasses, surfaceVariant === 'instrument' ? 'shadow-[0_20px_50px_-42px_rgba(0,0,0,0.9)]' : '']"
    >
        <CardContent :class="contentClasses">
            <div :class="metricVariant === 'top-metric' ? 'space-y-3' : 'space-y-4'">
                <div class="h-px w-full bg-linear-to-r from-transparent via-white/8 to-transparent" />

                <div class="flex items-start justify-between gap-3">
                    <div :class="metricVariant === 'top-metric' ? 'space-y-1.5' : 'space-y-2'">
                        <p class="text-[11px] font-semibold tracking-[0.16em] text-slate-500 uppercase">{{ title }}</p>
                        <p :class="metricVariant === 'top-metric' ? 'text-[34px] font-semibold leading-none' : 'text-4xl font-semibold leading-none'">
                            {{ value }}
                        </p>
                        <p v-if="secondaryValue" :class="metricVariant === 'top-metric' ? 'text-[13px] font-medium text-slate-400' : 'text-sm font-medium text-slate-400'">
                            {{ secondaryValue }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <div
                            v-if="icon"
                            :class="[
                                metricVariant === 'top-metric'
                                    ? 'rounded-lg border p-2 shadow-[inset_0_1px_0_rgba(255,255,255,0.04)]'
                                    : 'rounded-xl border p-2.5 shadow-[inset_0_1px_0_rgba(255,255,255,0.04)]',
                                iconClasses,
                            ]"
                        >
                            <component :is="icon" :class="metricVariant === 'top-metric' ? 'h-3.5 w-3.5' : 'h-4 w-4'" />
                        </div>
                        <span
                            :class="[
                                metricVariant === 'top-metric'
                                    ? 'inline-flex shrink-0 items-center rounded-full border px-2 py-0.5 text-[10px] font-medium tracking-[0.04em]'
                                    : 'inline-flex shrink-0 items-center rounded-full border px-2.5 py-1 text-[11px] font-medium tracking-[0.04em]',
                                statusClasses,
                            ]"
                        >
                            {{ priorityLabel }}
                        </span>
                    </div>
                </div>
            </div>

            <div :class="metricVariant === 'top-metric' ? 'mt-auto space-y-2' : 'mt-auto space-y-3'">
                <p
                    v-if="helperText || subtitle"
                    class="max-w-[16rem] text-[13px] text-slate-300"
                    :class="metricVariant === 'top-metric' ? 'line-clamp-1 min-h-[20px] leading-5' : 'line-clamp-2 leading-6'"
                >
                    {{ helperText ?? subtitle }}
                </p>
                <p
                    v-if="helperText && subtitle"
                    :class="metricVariant === 'top-metric'
                        ? 'text-[10px] uppercase tracking-[0.12em] text-slate-500'
                        : 'text-[11px] uppercase tracking-[0.14em] text-slate-500'"
                >
                    {{ subtitle }}
                </p>
            </div>
        </CardContent>
    </Card>
</template>
