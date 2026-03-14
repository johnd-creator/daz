<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { trending } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import { useTrending } from '@/composables/useTrending';
import TrendingChart from '@/components/trending/TrendingChart.vue';
import TrendingControls from '@/components/trending/TrendingControls.vue';
import TrendingStatistics from '@/components/trending/TrendingStatistics.vue';
import TrendingParameters from '@/components/trending/TrendingParameters.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Trending',
        href: trending(),
    },
];

const {
    loading,
    error,
    chartData,
    statistics,
    metadata,
    parameters,
    stackId,
    resolution,
    dateRange,
    fetchTrendingData,
    fetchStatistics,
    refresh,
    toggleParameter,
    isParameterSelected,
    executionTime,
    totalPoints,
    tableUsed,
} = useTrending();

const showStatistics = ref(false);
const activeTab = ref<'chart' | 'statistics'>('chart');

const availableParameters = [
    { code: 'SO2', name: 'Sulfur Dioxide', unit: 'mg/Nm³', color: '#ef4444' },
    { code: 'NOx', name: 'Nitrogen Oxides', unit: 'mg/Nm³', color: '#f97316' },
    { code: 'O2', name: 'Oxygen', unit: '%', color: '#3b82f6' },
    { code: 'PM', name: 'Particulate Matter', unit: 'mg/Nm³', color: '#8b5cf6' },
    { code: 'Hg', name: 'Mercury', unit: 'mg/Nm³', color: '#06b6d4' },
    { code: 'CO2', name: 'Carbon Dioxide', unit: '%', color: '#10b981' },
    { code: 'Laju_alir', name: 'Flow Rate', unit: 'Nm³/h', color: '#ec4899' },
];

const selectedParameterInfo = computed(() => {
    return availableParameters.filter(param => isParameterSelected(param.code));
});

const handleParameterToggle = (paramCode: string) => {
    toggleParameter(paramCode);
};

const handleRefresh = async () => {
    await refresh();
    if (showStatistics.value) {
        await fetchStatistics();
    }
};

const handleDateRangeChange = (newRange: { from: string; to: string }) => {
    dateRange.value = newRange;
};

const handleResolutionChange = (newResolution: 'raw' | '5min' | '1hour' | '1day') => {
    resolution.value = newResolution;
};

const handleApply = async () => {
    await fetchTrendingData();
    if (showStatistics.value) {
        await fetchStatistics();
    }
};

onMounted(async () => {
    await fetchTrendingData();
});
</script>

<template>
    <Head title="Trending" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-6">
            <div v-if="error" class="rounded-lg border border-red-500/50 bg-red-500/10 p-4 text-red-700 dark:text-red-400">
                Error loading trending data: {{ error }}
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
                <div class="lg:col-span-1">
                    <TrendingControls
                        :stack-id="stackId"
                        :resolution="resolution"
                        :date-range="dateRange"
                        :loading="loading"
                        @date-range-change="handleDateRangeChange"
                        @resolution-change="handleResolutionChange"
                        @apply="handleApply"
                        @refresh="handleRefresh"
                    />

                    <div class="mt-6">
                        <TrendingParameters
                            :available-parameters="availableParameters"
                            :selected-parameters="parameters"
                            @toggle="handleParameterToggle"
                        />
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <div v-if="loading && !chartData" class="flex items-center justify-center py-12">
                        <div class="text-center">
                            <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-current border-r-transparent align-[-0.125em] motion-reduce:animate-[spin_1.5s_linear_infinite]" />
                            <p class="mt-2 text-sm text-muted-foreground">Loading trending data...</p>
                        </div>
                    </div>

                    <div v-if="!loading && selectedParameterInfo.length === 0" class="flex items-center justify-center py-12">
                        <div class="text-center">
                            <p class="text-lg font-medium text-muted-foreground">No parameters selected</p>
                            <p class="mt-2 text-sm text-muted-foreground">Please select at least one parameter to view the trending chart</p>
                        </div>
                    </div>

                    <div v-if="chartData && selectedParameterInfo.length > 0">
                        <div class="mb-4 flex items-center justify-between">
                            <div>
                                <h2 class="text-2xl font-bold">Parameter Trending</h2>
                                <p class="text-sm text-muted-foreground">
                                    {{ selectedParameterInfo.map(p => p.name).join(', ') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-4">
                                <button
                                    :class="[
                                        'rounded-lg px-3 py-1.5 text-sm font-medium transition-colors',
                                        activeTab === 'chart'
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-muted text-muted-foreground hover:bg-muted/80',
                                    ]"
                                    @click="activeTab = 'chart'"
                                >
                                    Chart
                                </button>
                                <button
                                    :class="[
                                        'rounded-lg px-3 py-1.5 text-sm font-medium transition-colors',
                                        activeTab === 'statistics'
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-muted text-muted-foreground hover:bg-muted/80',
                                    ]"
                                    @click="activeTab = 'statistics'; fetchStatistics();"
                                >
                                    Statistics
                                </button>
                            </div>
                        </div>

                        <div v-if="activeTab === 'chart'" class="rounded-lg border bg-card p-6">
                            <TrendingChart
                                :key="selectedParameterInfo.map(p => p.code).sort().join(',')"
                                :data="chartData"
                                :parameters="selectedParameterInfo"
                                :loading="loading"
                            />
                        </div>

                        <div v-if="activeTab === 'statistics'" class="rounded-lg border bg-card p-6">
                            <TrendingStatistics
                                :statistics="statistics"
                                :parameters="selectedParameterInfo"
                                :loading="loading"
                            />
                        </div>

                        <div class="mt-4 flex items-center justify-between rounded-lg border bg-card px-4 py-2 text-sm">
                            <div class="flex items-center gap-4">
                                <span class="text-muted-foreground">
                                    Total Points: <span class="font-semibold text-foreground">{{ totalPoints.toLocaleString() }}</span>
                                </span>
                                <span class="text-muted-foreground">
                                    Table: <span class="font-semibold text-foreground">{{ tableUsed }}</span>
                                </span>
                            </div>
                            <div class="text-muted-foreground">
                                Execution Time: <span class="font-semibold text-foreground">{{ executionTime.toFixed(2) }} ms</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
