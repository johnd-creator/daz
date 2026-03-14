import { ref } from 'vue';
import type { DashboardSummary, RawDashboardSummary } from '@/types/dashboard';
import axios from 'axios';

export function useDashboard() {
    const summary = ref<DashboardSummary | null>(null);
    const loading = ref(false);
    const initialLoad = ref(true);
    const error = ref<string | null>(null);

    const fetchSummary = async () => {
        // Only show loading on initial load, not on background refreshes
        if (initialLoad.value) {
            loading.value = true;
        }
        error.value = null;

        try {
            const response = await axios.get<{ success: boolean; data: DashboardSummary }>('/api/v1/dashboard/summary');

            if (response.data.success) {
                summary.value = response.data.data;
            } else {
                error.value = 'Failed to fetch dashboard summary';
            }
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'An error occurred';
            console.error('Error fetching dashboard summary:', err);
        } finally {
            loading.value = false;
            initialLoad.value = false;
        }
    };

    const refresh = () => {
        return fetchSummary();
    };

    return {
        summary,
        loading,
        error,
        refresh,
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