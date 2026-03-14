<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import ApexChart from 'vue3-apexcharts';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';

interface Props {
    code: string;
    name: string;
    value: number | null;
    unit: string;
    threshold: number;
    waktu?: string | null;
    loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

// Chart component refs for direct API access
const gaugeChartRef = ref<InstanceType<typeof ApexChart> | null>(null);

// OPTIMIZED: Combine status calculations into single computed property
const statusData = computed(() => {
    if (props.value === null) {
        return {
            status: 'unknown',
            color: '#6b7280',
            text: 'No Data',
            class: 'bg-gray-500/10 text-gray-700 dark:text-gray-400 border-gray-500/20',
        };
    }
    if (props.value > props.threshold * 2) {
        return {
            status: 'exceeded',
            color: '#ef4444',
            text: 'Exceeded',
            class: 'bg-red-500/10 text-red-700 dark:text-red-400 border-red-500/20',
        };
    }
    if (props.value > props.threshold) {
        return {
            status: 'warning',
            color: '#eab308',
            text: 'Warning',
            class: 'bg-yellow-500/10 text-yellow-700 dark:text-yellow-400 border-yellow-500/20',
        };
    }
    return {
        status: 'normal',
        color: '#22c55e',
        text: 'Normal',
        class: 'bg-green-500/10 text-green-700 dark:text-green-400 border-green-500/20',
    };
});

const status = computed(() => statusData.value.status);
const statusClass = computed(() => statusData.value.class);
const statusText = computed(() => statusData.value.text);
const gaugeColor = computed(() => statusData.value.color);

const relativeTime = computed(() => {
    if (!props.waktu) return '';

    const time = new Date(props.waktu);
    const now = new Date();
    const diff = Math.floor((now.getTime() - time.getTime()) / 1000);

    if (diff < 60) return `${diff}s ago`;
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    return time.toLocaleDateString();
});

// Calculate percentage (value vs max)
const gaugeSeries = computed(() => {
    if (props.value === null) return [0];
    const max = Math.max(props.threshold * 2.5, props.value * 1.2);
    return [(props.value / max) * 100];
});

// OPTIMIZED: Disable animations for background updates (only animate on initial load)
const gaugeOptions = computed(() => ({
    chart: {
        type: 'radialBar' as const,
        height: 200,
        fontFamily: 'inherit',
        animations: { enabled: props.loading, speed: 400 },  // Only animate on initial load
    },
    plotOptions: {
        radialBar: {
            startAngle: -90,
            endAngle: 90,
            hollow: {
                size: '50%',
                background: 'transparent',
            },
            track: {
                background: '#f1f5f9',
                strokeWidth: '97%',
            },
            dataLabels: {
                name: { show: false },
                value: {
                    offsetY: -5,
                    fontSize: '24px',
                    fontWeight: 600,
                    color: '#1e293b',
                    formatter: () => props.value?.toFixed(2) ?? '-',
                },
            },
        },
    },
    fill: {
        type: 'solid',
        colors: [gaugeColor.value],
    },
    stroke: {
        lineCap: 'round',
    },
}));

// Format value for display
const displayValue = computed(() => {
    if (props.value === null) return '-';
    const decimals = props.code === 'Hg' ? 4 : 2;
    return props.value.toFixed(decimals);
});

// Format threshold for display (3 decimal places)
const displayThreshold = computed(() => {
    return Number(props.threshold).toFixed(3);
});

// Track component mount state
const isMounted = ref(false);

// OPTIMIZED: Custom debounce function to avoid lodash dependency
function debounce<T extends (...args: any[]) => any>(func: T, wait: number): T {
    let timeout: ReturnType<typeof setTimeout> | null = null;
    return ((...args: any[]) => {
        if (timeout) clearTimeout(timeout);
        timeout = setTimeout(() => func(...args), wait);
    }) as T;
}

// OPTIMIZED: Debounced chart updates to prevent main thread blocking
const debouncedGaugeUpdate = debounce((newSeries: number[]) => {
    if (gaugeChartRef.value) {
        gaugeChartRef.value.updateSeries(newSeries, false);  // No animation for updates
    }
}, 300);

// Watch for value changes and update chart smoothly
watch(
    () => props.value,
    (newValue, oldValue) => {
        if (newValue === null || newValue === oldValue) {
            return;
        }

        const max = Math.max(props.threshold * 2.5, newValue * 1.2);
        const newSeries = [(newValue / max) * 100];

        // Use debounced update for smoother performance
        if (isMounted.value && gaugeChartRef.value) {
            debouncedGaugeUpdate(newSeries);
        }
    },
    { immediate: false }
);

onMounted(() => {
    isMounted.value = true;
});

onUnmounted(() => {
    isMounted.value = false;
});
</script>

<template>
    <Card
        class="hover:shadow-md transition-shadow"
        :class="status === 'exceeded' ? 'border-red-500/50' : ''"
    >
        <CardContent class="p-4 space-y-4">
            <!-- Loading Skeleton -->
            <div v-if="loading" class="space-y-4">
                <div class="flex items-center justify-between">
                    <Skeleton class="h-4 w-20" />
                    <Skeleton class="h-6 w-16" />
                </div>
                <Skeleton class="h-40 w-full" />
                <Skeleton class="h-12 w-full" />
            </div>

            <!-- Content -->
            <div v-else class="space-y-4">
                <!-- Header: Name + Status Badge -->
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-sm text-slate-700">{{ name }}</h3>
                    <Badge variant="outline" :class="statusClass">
                        {{ statusText }}
                    </Badge>
                </div>

                <!-- Circular Gauge -->
                <div v-if="isMounted" class="flex justify-center">
                    <ApexChart
                        ref="gaugeChartRef"
                        :options="gaugeOptions"
                        :series="gaugeSeries"
                        height="200"
                        type="radialBar"
                    />
                </div>

                <!-- Value + Unit -->
                <div class="text-center">
                    <span class="text-2xl font-bold text-slate-900">
                        {{ displayValue }}
                    </span>
                    <span class="text-sm text-slate-500 ml-1">{{ unit }}</span>
                </div>

                <!-- Footer: Threshold + Timestamp -->
                <div class="flex items-center justify-between text-xs text-slate-500">
                    <span>Threshold: {{ displayThreshold }} {{ unit }}</span>
                    <span v-if="waktu">{{ relativeTime }}</span>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
