import { ref, computed, watch } from 'vue';
import axios from 'axios';
import type {
    TrendingDataRequest,
    TrendingDataResponse,
    TrendingStatisticsRequest,
    TrendingStatisticsResponse,
    TrendingCompareRequest,
    TrendingCompareResponse,
} from '@/types/trending';

const apiClient = axios.create({
    baseURL: '/api/v1',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
});

export function useTrending() {
    const loading = ref(false);
    const error = ref<string | null>(null);
    const chartData = ref<TrendingDataResponse['data'] | null>(null);
    const statistics = ref<TrendingStatisticsResponse['data'] | null>(null);
    const comparison = ref<TrendingCompareResponse['data'] | null>(null);
    const metadata = ref<TrendingDataResponse['meta'] | null>(null);

    const parameters = ref<string[]>(['SO2', 'NOx', 'O2', 'PM']);
    const stackId = ref<string>('1');
    const resolution = ref<'raw' | '5min' | '1hour' | '1day'>('5min');
    const dateRange = ref<{
        from: string;
        to: string;
    }>({
        from: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
        to: new Date().toISOString().slice(0, 10),
    });

    const fetchTrendingData = async (): Promise<void> => {
        if (parameters.value.length === 0) {
            error.value = 'Please select at least one parameter';
            chartData.value = null;
            metadata.value = null;
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams();
            params.append('stack_id', stackId.value);
            parameters.value.forEach(param => params.append('parameters[]', param));
            params.append('from', dateRange.value.from);
            params.append('to', dateRange.value.to);
            params.append('resolution', resolution.value);

            const response = await apiClient.get<TrendingDataResponse>(
                `/trending/data?${params.toString()}`
            );

            chartData.value = response.data.data;
            metadata.value = response.data.meta;
        } catch (err: any) {
            if (err.response?.status === 422 && err.response?.data?.errors) {
                const validationErrors = err.response.data.errors;
                const errorMessages = Object.values(validationErrors).flat();
                error.value = `Validation Error: ${errorMessages.join(', ')}`;
                console.error('Validation Errors:', validationErrors);
            } else {
                error.value = err instanceof Error ? err.message : 'Failed to fetch trending data';
            }
            throw err;
        } finally {
            loading.value = false;
        }
    };

    const fetchStatistics = async (): Promise<void> => {
        if (parameters.value.length === 0) {
            error.value = 'Please select at least one parameter';
            statistics.value = null;
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams();
            params.append('stack_id', stackId.value);
            parameters.value.forEach(param => params.append('parameters[]', param));
            params.append('from', dateRange.value.from);
            params.append('to', dateRange.value.to);

            const response = await apiClient.get<TrendingStatisticsResponse>(
                `/trending/statistics?${params.toString()}`
            );

            statistics.value = response.data.data;
        } catch (err: any) {
            if (err.response?.status === 422 && err.response?.data?.errors) {
                const validationErrors = err.response.data.errors;
                const errorMessages = Object.values(validationErrors).flat();
                error.value = `Validation Error: ${errorMessages.join(', ')}`;
                console.error('Validation Errors:', validationErrors);
            } else {
                error.value = err instanceof Error ? err.message : 'Failed to fetch statistics';
            }
            throw err;
        } finally {
            loading.value = false;
        }
    };

    const fetchComparison = async (
        period1Start: string,
        period1End: string,
        period2Start: string,
        period2End: string
    ): Promise<void> => {
        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams();
            params.append('stack_id', stackId.value);
            parameters.value.forEach(param => params.append('parameters[]', param));
            params.append('period1_start', period1Start);
            params.append('period1_end', period1End);
            params.append('period2_start', period2Start);
            params.append('period2_end', period2End);
            params.append('resolution', resolution.value);

            const response = await apiClient.get<TrendingCompareResponse>(
                `/trending/compare?${params.toString()}`
            );

            comparison.value = response.data.data;
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Failed to fetch comparison';
            throw err;
        } finally {
            loading.value = false;
        }
    };

    const refresh = async (): Promise<void> => {
        await fetchTrendingData();
    };

    const toggleParameter = (param: string): void => {
        const index = parameters.value.indexOf(param);
        if (index > -1) {
            parameters.value.splice(index, 1);
        } else {
            parameters.value.push(param);
        }
    };

    const isParameterSelected = (param: string): boolean => {
        return parameters.value.includes(param);
    };

    const executionTime = computed(() => metadata.value?.execution_time_ms ?? 0);
    const totalPoints = computed(() => metadata.value?.total_points ?? 0);
    const tableUsed = computed(() => metadata.value?.table_used ?? '');

    watch(parameters, (newParams) => {
        if (newParams.length === 0) {
            chartData.value = null;
            metadata.value = null;
            statistics.value = null;
        }
    });

    return {
        loading,
        error,
        chartData,
        statistics,
        comparison,
        metadata,
        parameters,
        stackId,
        resolution,
        dateRange,
        fetchTrendingData,
        fetchStatistics,
        fetchComparison,
        refresh,
        toggleParameter,
        isParameterSelected,
        executionTime,
        totalPoints,
        tableUsed,
    };
}
