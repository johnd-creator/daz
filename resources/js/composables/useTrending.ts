import axios from 'axios';
import { computed, ref, watch } from 'vue';
import type {
    TrendingCompareRequest,
    TrendingCompareResponse,
    TrendingDataResponse,
    TrendingOptionCerobong,
    TrendingOptionParameter,
    TrendingOptionsResponse,
    TrendingResolution,
    TrendingStatisticsResponse,
} from '@/types/trending';

const apiClient = axios.create({
    baseURL: '/api/v1',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
});

const DEFAULT_PARAMETER_LIMIT = 4;

export function useTrending() {
    const loading = ref(false);
    const optionsLoading = ref(false);
    const error = ref<string | null>(null);
    const chartData = ref<TrendingDataResponse['data'] | null>(null);
    const statistics = ref<TrendingStatisticsResponse['data'] | null>(null);
    const comparison = ref<TrendingCompareResponse['data'] | null>(null);
    const metadata = ref<TrendingDataResponse['meta'] | null>(null);
    const availableCerobongs = ref<TrendingOptionCerobong[]>([]);

    const parameters = ref<string[]>([]);
    const stackId = ref<string>('');
    const resolution = ref<TrendingResolution>('5min');
    const dateRange = ref<{
        from: string;
        to: string;
    }>({
        from: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
        to: new Date().toISOString().slice(0, 10),
    });

    const availableParameters = computed<TrendingOptionParameter[]>(() => {
        return availableCerobongs.value.find(cerobong => cerobong.stack_id === stackId.value)?.parameters ?? [];
    });

    const initializeDefaults = (defaultStackId?: string | null): void => {
        const selectedStackId = defaultStackId
            ?? availableCerobongs.value[0]?.stack_id
            ?? '';

        stackId.value = selectedStackId;

        if (availableParameters.value.length > 0) {
            parameters.value = availableParameters.value
                .slice(0, DEFAULT_PARAMETER_LIMIT)
                .map(parameter => parameter.code);
        }
    };

    const loadOptions = async (): Promise<void> => {
        optionsLoading.value = true;
        error.value = null;

        try {
            const response = await apiClient.get<TrendingOptionsResponse>('/trending/options');

            availableCerobongs.value = response.data.data.cerobongs;
            initializeDefaults(response.data.data.default_stack_id);
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Failed to load trending options';
            throw err;
        } finally {
            optionsLoading.value = false;
        }
    };

    const fetchTrendingData = async (): Promise<void> => {
        if (!stackId.value) {
            error.value = 'Please select a cerobong';
            chartData.value = null;
            metadata.value = null;
            return;
        }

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
            parameters.value.forEach(parameter => params.append('parameters[]', parameter));
            params.append('from', dateRange.value.from);
            params.append('to', dateRange.value.to);
            params.append('resolution', resolution.value);

            const response = await apiClient.get<TrendingDataResponse>(`/trending/data?${params.toString()}`);

            chartData.value = response.data.data;
            metadata.value = response.data.meta;
        } catch (err: unknown) {
            if (axios.isAxiosError(err) && err.response?.status === 422 && err.response.data?.errors) {
                const validationErrors = err.response.data.errors as Record<string, string[]>;
                const errorMessages = Object.values(validationErrors).flat();
                error.value = `Validation Error: ${errorMessages.join(', ')}`;
            } else {
                error.value = err instanceof Error ? err.message : 'Failed to fetch trending data';
            }

            throw err;
        } finally {
            loading.value = false;
        }
    };

    const fetchStatistics = async (): Promise<void> => {
        if (!stackId.value || parameters.value.length === 0) {
            error.value = 'Please select a cerobong and at least one parameter';
            statistics.value = null;
            return;
        }

        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams();
            params.append('stack_id', stackId.value);
            parameters.value.forEach(parameter => params.append('parameters[]', parameter));
            params.append('from', dateRange.value.from);
            params.append('to', dateRange.value.to);
            params.append('resolution', resolution.value);

            const response = await apiClient.get<TrendingStatisticsResponse>(
                `/trending/statistics?${params.toString()}`
            );

            statistics.value = response.data.data;
        } catch (err: unknown) {
            if (axios.isAxiosError(err) && err.response?.status === 422 && err.response.data?.errors) {
                const validationErrors = err.response.data.errors as Record<string, string[]>;
                const errorMessages = Object.values(validationErrors).flat();
                error.value = `Validation Error: ${errorMessages.join(', ')}`;
            } else {
                error.value = err instanceof Error ? err.message : 'Failed to fetch statistics';
            }

            throw err;
        } finally {
            loading.value = false;
        }
    };

    const fetchComparison = async (request: TrendingCompareRequest): Promise<void> => {
        loading.value = true;
        error.value = null;

        try {
            const params = new URLSearchParams();
            params.append('stack_id', request.stack_id);
            request.parameters.forEach(parameter => params.append('parameters[]', parameter));
            params.append('period1_start', request.period1_start);
            params.append('period1_end', request.period1_end);
            params.append('period2_start', request.period2_start);
            params.append('period2_end', request.period2_end);
            params.append('resolution', request.resolution ?? resolution.value);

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

    const toggleParameter = (parameterCode: string): void => {
        const index = parameters.value.indexOf(parameterCode);

        if (index > -1) {
            parameters.value.splice(index, 1);

            return;
        }

        parameters.value.push(parameterCode);
    };

    const isParameterSelected = (parameterCode: string): boolean => {
        return parameters.value.includes(parameterCode);
    };

    watch(stackId, (newStackId) => {
        if (!newStackId) {
            parameters.value = [];
            chartData.value = null;
            statistics.value = null;
            metadata.value = null;

            return;
        }

        const validCodes = availableParameters.value.map(parameter => parameter.code);
        const retainedParameters = parameters.value.filter(parameter => validCodes.includes(parameter));

        parameters.value = retainedParameters.length > 0
            ? retainedParameters
            : availableParameters.value.slice(0, DEFAULT_PARAMETER_LIMIT).map(parameter => parameter.code);

        chartData.value = null;
        statistics.value = null;
        metadata.value = null;
    });

    watch(parameters, (newParameters) => {
        if (newParameters.length === 0) {
            chartData.value = null;
            metadata.value = null;
            statistics.value = null;
        }
    });

    const executionTime = computed(() => metadata.value?.execution_time_ms ?? 0);
    const totalPoints = computed(() => metadata.value?.total_points ?? 0);
    const dataSource = computed(() => metadata.value?.data_source ?? '');
    const dataMode = computed(() => metadata.value?.data_mode ?? 'adjusted');

    return {
        loading,
        optionsLoading,
        error,
        chartData,
        statistics,
        comparison,
        metadata,
        parameters,
        stackId,
        resolution,
        dateRange,
        availableCerobongs,
        availableParameters,
        loadOptions,
        fetchTrendingData,
        fetchStatistics,
        fetchComparison,
        refresh,
        toggleParameter,
        isParameterSelected,
        executionTime,
        totalPoints,
        dataSource,
        dataMode,
    };
}
