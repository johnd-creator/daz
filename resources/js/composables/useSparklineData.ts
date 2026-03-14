import { ref } from 'vue';
import type { Ref } from 'vue';
import axios from 'axios';

export interface SparklineData {
  values: number[];
  timestamps: string[];
}

export function useSparklineData(stackId: string | Ref<string>, parameters: Ref<string[]>) {
  const sparklineData = ref<Record<string, SparklineData>>({});
  const loading = ref(false);
  const initialLoad = ref(true);
  const error = ref<string | null>(null);

  const fetchSparklineData = async () => {
    const currentStackId = typeof stackId === 'string' ? stackId : stackId.value;
    if (!currentStackId || parameters.value.length === 0) return;

    // Only show loading on initial load, not on background refreshes
    if (initialLoad.value) {
      loading.value = true;
    }
    error.value = null;

    try {
      const response = await axios.get<{
        success: boolean;
        data: Record<string, SparklineData>;
      }>('/api/v1/dashboard/sparkline', {
        params: {
          stack_id: currentStackId,
          parameters: parameters.value,
          minutes: 2,        // OPTIMIZED: Reduced from 5 minutes (60% reduction in data transfer)
          resolution: 'raw', // FIXED: Use raw data since data_5min table doesn't exist in PostgreSQL
        },
      });

      if (response.data.success) {
        sparklineData.value = response.data.data;
      }
    } catch (err) {
      error.value = err instanceof Error ? err.message : 'Failed to fetch sparkline data';
      console.error('Sparkline data error:', err);
    } finally {
      loading.value = false;
      initialLoad.value = false;
    }
  };

  const refreshSparkline = () => {
    return fetchSparklineData();
  };

  return {
    sparklineData,
    loading,
    error,
    refreshSparkline,
  };
}
