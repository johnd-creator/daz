import axios from 'axios';
import { ref } from 'vue';
import type {
    DashboardLiveData,
    DashboardLiveMeta,
    DashboardMetadata,
    RawDashboardSummary,
    SensorConnectionInfo,
    SensorReading,
} from '@/types/dashboard';

export function useDashboard() {
    const metadata = ref<DashboardMetadata | null>(null);
    const live = ref<DashboardLiveData | null>(null);
    const loading = ref(false);
    const initialLoad = ref(true);
    const liveRefreshing = ref(false);
    const error = ref<string | null>(null);
    const defaultLiveMeta: DashboardLiveMeta = {
        data_status: 'ok',
        last_successful_at: null,
    };

    const mergeLatestReadings = (
        target: Record<string, Record<string, SensorReading | null>>,
        incoming: Record<string, Record<string, SensorReading | null>>
    ): void => {
        for (const cerobongCode of Object.keys(target)) {
            if (!(cerobongCode in incoming)) {
                delete target[cerobongCode];
            }
        }

        for (const [cerobongCode, parameterReadings] of Object.entries(incoming)) {
            if (!target[cerobongCode]) {
                target[cerobongCode] = {};
            }

            const targetReadings = target[cerobongCode];

            for (const parameterCode of Object.keys(targetReadings)) {
                if (!(parameterCode in parameterReadings)) {
                    delete targetReadings[parameterCode];
                }
            }

            for (const [parameterCode, reading] of Object.entries(parameterReadings)) {
                targetReadings[parameterCode] = reading;
            }
        }
    };

    const applyLiveData = (incoming: DashboardLiveData): void => {
        if (!live.value) {
            live.value = incoming;
            return;
        }

        live.value.active_cerobongs = incoming.active_cerobongs;
        live.value.maintenance_cerobongs = incoming.maintenance_cerobongs;
        live.value.broken_cerobongs = incoming.broken_cerobongs;
        live.value.alerts = incoming.alerts;
        live.value.last_updated = incoming.last_updated;
        live.value.meta = incoming.meta;
        live.value.sensor_status_by_cerobong = incoming.sensor_status_by_cerobong;

        mergeLatestReadings(live.value.latest_readings, incoming.latest_readings);
    };

    const fetchMetadata = async (): Promise<void> => {
        // Only show loading on initial load, not on background refreshes
        if (initialLoad.value) {
            loading.value = true;
        }
        error.value = null;

        try {
            const response = await axios.get<{ success: boolean; data: DashboardMetadata }>('/api/v1/dashboard/summary');

            if (response.data.success) {
                metadata.value = response.data.data;
            } else {
                error.value = 'Failed to fetch dashboard metadata';
            }
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'Failed to fetch dashboard metadata';
            console.error('Error fetching dashboard metadata:', err);
        }
    };

    const fetchLiveData = async (): Promise<void> => {
        if (liveRefreshing.value) {
            return;
        }

        liveRefreshing.value = true;

        try {
            const response = await axios.get<{
                success: boolean;
                data: Omit<DashboardLiveData, 'meta'> & {
                    sensor_status_by_cerobong?: Record<string, SensorConnectionInfo>;
                };
                meta?: DashboardLiveMeta;
            }>('/api/v1/dashboard/live');

            if (response.data.success) {
                applyLiveData({
                    ...response.data.data,
                    sensor_status_by_cerobong: response.data.data.sensor_status_by_cerobong ?? {},
                    meta: response.data.meta ?? defaultLiveMeta,
                });
                error.value = null;
            } else if (initialLoad.value) {
                error.value = 'Failed to fetch live dashboard data';
            }
        } catch (err) {
            if (initialLoad.value) {
                error.value = err instanceof Error ? err.message : 'Failed to fetch live dashboard data';
            }
            console.error('Error fetching live dashboard data:', err);
        } finally {
            liveRefreshing.value = false;
        }
    };

    const refreshAll = async (): Promise<void> => {
        if (initialLoad.value) {
            loading.value = true;
        }

        await Promise.all([
            fetchMetadata(),
            fetchLiveData(),
        ]);

        loading.value = false;
        initialLoad.value = false;
    };

    const refreshLive = async (): Promise<void> => {
        await fetchLiveData();
    };

    return {
        metadata,
        live,
        loading,
        liveRefreshing,
        error,
        refreshAll,
        refreshLive,
    };
}

export function useRawDashboard() {
    const summary = ref<RawDashboardSummary | null>(null);
    const loading = ref(false);
    const initialLoad = ref(true);
    const error = ref<string | null>(null);

    const fetchRawSummary = async () => {
        // Only show loading on initial load, not on background refreshes
        if (initialLoad.value) {
            loading.value = true;
        }
        error.value = null;

        try {
            const response = await axios.get<{ success: boolean; data: RawDashboardSummary }>('/api/v1/dashboard/raw');

            if (response.data.success) {
                summary.value = response.data.data;
            } else {
                error.value = 'Failed to fetch raw dashboard data';
            }
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'An error occurred';
            console.error('Error fetching raw dashboard:', err);
        } finally {
            loading.value = false;
            initialLoad.value = false;
        }
    };

    const refresh = () => {
        return fetchRawSummary();
    };

    return {
        summary,
        loading,
        error,
        refresh,
    };
}
