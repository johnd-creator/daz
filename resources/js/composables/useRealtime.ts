import { ref } from 'vue';
import type { DashboardRealtime, CerobongStatus } from '@/types/dashboard';
import axios from 'axios';

export function useRealtime(stackId?: string) {
    const data = ref<DashboardRealtime | null>(null);
    const cerobongData = ref<CerobongStatus | null>(null);
    const loading = ref(false);
    const error = ref<string | null>(null);

    const fetchRealtime = async () => {
        loading.value = true;
        error.value = null;

        try {
            const url = stackId
                ? `/api/v1/sensor/realtime/${stackId}`
                : '/api/v1/dashboard/realtime';

            const response = await axios.get<{ success: boolean; data: any }>(url);

            if (response.data.success) {
                if (stackId) {
                    cerobongData.value = response.data.data;
                } else {
                    data.value = response.data.data;
                }
            } else {
                error.value = 'Failed to fetch realtime data';
            }
        } catch (err) {
            error.value = err instanceof Error ? err.message : 'An error occurred';
            console.error('Error fetching realtime data:', err);
        } finally {
            loading.value = false;
        }
    };

    const refresh = () => {
        return fetchRealtime();
    };

    return {
        data,
        cerobongData,
        loading,
        error,
        refresh,
    };
}