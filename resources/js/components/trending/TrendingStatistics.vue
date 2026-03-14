<script setup lang="ts">
import type { ParameterStatistics } from '@/types/trending';
import type { Parameter } from '@/types/trending';

interface Props {
    statistics: {
        [parameterCode: string]: ParameterStatistics;
    } | null;
    parameters: Parameter[];
    loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const getParameterInfo = (code: string): Parameter | undefined => {
    return props.parameters.find(p => p.code === code);
};

const formatValue = (value: number | null): string => {
    if (value === null) {
        return 'N/A';
    }
    return value.toFixed(2);
};

const getPercentageColor = (percentage: number): string => {
    if (percentage > 10) {
        return 'text-red-500';
    }
    if (percentage < -10) {
        return 'text-green-500';
    }
    return 'text-muted-foreground';
};
</script>

<template>
    <div v-if="loading" class="flex items-center justify-center py-12">
        <div class="text-center">
            <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-current border-r-transparent align-[-0.125em] motion-reduce:animate-[spin_1.5s_linear_infinite]" />
            <p class="mt-2 text-sm text-muted-foreground">Loading statistics...</p>
        </div>
    </div>

    <div v-else-if="statistics" class="space-y-6">
        <div
            v-for="(stat, code) in statistics"
            :key="code"
            class="rounded-lg border bg-card p-4"
        >
            <div class="mb-4 flex items-center gap-3">
                <span
                    class="inline-block h-4 w-4 rounded-full"
                    :style="{ backgroundColor: getParameterInfo(code)?.color }"
                />
                <div>
                    <h3 class="text-lg font-semibold">{{ getParameterInfo(code)?.name ?? code }}</h3>
                    <p class="text-sm text-muted-foreground">{{ getParameterInfo(code)?.unit ?? '' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <div class="rounded-md border p-3">
                    <div class="text-xs text-muted-foreground">Count</div>
                    <div class="text-xl font-semibold">{{ stat.count.toLocaleString() }}</div>
                </div>

                <div class="rounded-md border p-3">
                    <div class="text-xs text-muted-foreground">Average</div>
                    <div class="text-xl font-semibold">{{ formatValue(stat.avg) }}</div>
                </div>

                <div class="rounded-md border p-3">
                    <div class="text-xs text-muted-foreground">Min</div>
                    <div class="text-xl font-semibold">{{ formatValue(stat.min) }}</div>
                </div>

                <div class="rounded-md border p-3">
                    <div class="text-xs text-muted-foreground">Max</div>
                    <div class="text-xl font-semibold">{{ formatValue(stat.max) }}</div>
                </div>
            </div>

            <div class="mt-4">
                <div class="mb-2 text-sm font-medium">Standard Deviation</div>
                <div class="rounded-md border p-3">
                    <div class="text-lg font-semibold">{{ formatValue(stat.stddev) }}</div>
                </div>
            </div>

            <div class="mt-4">
                <div class="mb-2 text-sm font-medium">Percentiles</div>
                <div class="grid grid-cols-5 gap-2">
                    <div class="rounded-md border p-2 text-center">
                        <div class="text-xs text-muted-foreground">p25</div>
                        <div class="font-semibold">{{ formatValue(stat.percentile.p25) }}</div>
                    </div>
                    <div class="rounded-md border p-2 text-center">
                        <div class="text-xs text-muted-foreground">p50</div>
                        <div class="font-semibold">{{ formatValue(stat.percentile.p50) }}</div>
                    </div>
                    <div class="rounded-md border p-2 text-center">
                        <div class="text-xs text-muted-foreground">p75</div>
                        <div class="font-semibold">{{ formatValue(stat.percentile.p75) }}</div>
                    </div>
                    <div class="rounded-md border p-2 text-center">
                        <div class="text-xs text-muted-foreground">p90</div>
                        <div class="font-semibold">{{ formatValue(stat.percentile.p90) }}</div>
                    </div>
                    <div class="rounded-md border p-2 text-center">
                        <div class="text-xs text-muted-foreground">p95</div>
                        <div class="font-semibold">{{ formatValue(stat.percentile.p95) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-else class="flex items-center justify-center py-12 text-muted-foreground">
        No statistics available
    </div>
</template>
