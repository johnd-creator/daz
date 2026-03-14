<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref, computed } from 'vue';
import TrendingChart from '@/components/trending/TrendingChart.vue';
import TrendingControls from '@/components/trending/TrendingControls.vue';
import TrendingParameters from '@/components/trending/TrendingParameters.vue';
import TrendingStatistics from '@/components/trending/TrendingStatistics.vue';
import { useTrending } from '@/composables/useTrending';
import AppLayout from '@/layouts/AppLayout.vue';
import { trending } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import type { TrendingResolution } from '@/types/trending';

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
    parameters,
    stackId,
    resolution,
    dateRange,
    availableCerobongs,
    availableParameters,
    loadOptions,
    fetchTrendingData,
    fetchStatistics,
    refresh,
    toggleParameter,
    isParameterSelected,
    executionTime,
    totalPoints,
    dataSource,
    dataMode,
} = useTrending();

const activeTab = ref<'chart' | 'statistics'>('chart');

const selectedParameterInfo = computed(() => {
    return availableParameters.value.filter(param => isParameterSelected(param.code));
});

const handleParameterToggle = (paramCode: string) => {
    toggleParameter(paramCode);
};

const handleStackChange = (newStackId: string) => {
    stackId.value = newStackId;
};

const handleRefresh = async () => {
    await refresh();
    if (activeTab.value === 'statistics') {
        await fetchStatistics();
    }
};

const handleDateRangeChange = (newRange: { from: string; to: string }) => {
    dateRange.value = newRange;
};

const handleResolutionChange = (newResolution: TrendingResolution) => {
    resolution.value = newResolution;
};

const handleApply = async () => {
    await fetchTrendingData();
    if (activeTab.value === 'statistics') {
        await fetchStatistics();
    }
};

onMounted(async () => {
    await loadOptions();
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
                        :available-stacks="availableCerobongs"
                        :stack-id="stackId"
                        :resolution="resolution"
                        :date-range="dateRange"
                        :loading="loading"
                        @stack-change="handleStackChange"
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
                                :data="chartData"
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
                                    Source: <span class="font-semibold text-foreground">{{ dataSource }}</span>
                                </span>
                                <span class="text-muted-foreground">
                                    Mode: <span class="font-semibold text-foreground">{{ dataMode }}</span>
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
