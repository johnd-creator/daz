<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount, watch, computed } from 'vue';
import * as echarts from 'echarts';
import type { EChartsOption } from 'echarts';
import type { Parameter } from '@/types/trending';

interface Props {
    data: {
        timestamps: string[];
        [parameterCode: string]: number[] | string[];
    };
    parameters: Parameter[];
    loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const chartRef = ref<HTMLDivElement>();
const chartInstance = ref<echarts.ECharts>();

const getParameterColor = (paramCode: string): string => {
    const param = props.parameters.find(p => p.code === paramCode);
    return param?.color ?? '#3b82f6';
};

const getParameterName = (paramCode: string): string => {
    const param = props.parameters.find(p => p.code === paramCode);
    return param?.name ?? paramCode;
};

const getParameterUnit = (paramCode: string): string => {
    const param = props.parameters.find(p => p.code === paramCode);
    return param?.unit ?? '';
};

const chartOption = computed<EChartsOption>(() => {
    if (!props.data.timestamps || props.data.timestamps.length === 0 || props.parameters.length === 0) {
        return {};
    }

    const series: EChartsOption['series'] = props.parameters
        .filter(param => props.data[param.code] && Array.isArray(props.data[param.code]))
        .map(param => ({
            name: getParameterName(param.code),
            type: 'line',
            data: props.data[param.code] as number[],
            smooth: true,
            symbol: 'circle',
            symbolSize: 4,
            lineStyle: {
                width: 2,
            },
            itemStyle: {
                color: getParameterColor(param.code),
            },
        }));

    return {
        tooltip: {
            trigger: 'axis',
            axisPointer: {
                type: 'cross',
                label: {
                    backgroundColor: '#6a7985',
                },
            },
            formatter: (params: any) => {
                if (!Array.isArray(params) || params.length === 0) {
                    return '';
                }

                const timestamp = params[0].axisValue;
                let tooltip = `<div class="font-semibold mb-2">${timestamp}</div>`;

                params.forEach((param: any) => {
                    const unit = getParameterUnit(param.seriesName);
                    tooltip += `
                        <div class="flex items-center justify-between gap-4">
                            <span class="flex items-center gap-2">
                                <span class="inline-block w-3 h-3 rounded-full" style="background-color: ${param.color}"></span>
                                ${param.seriesName}:
                            </span>
                            <span class="font-semibold">${param.value} ${unit}</span>
                        </div>
                    `;
                });

                return tooltip;
            },
        },
        legend: {
            data: props.parameters.map(p => p.name),
            top: 10,
            left: 'center',
        },
        grid: {
            left: '3%',
            right: '4%',
            bottom: '3%',
            top: '15%',
            containLabel: true,
        },
        xAxis: {
            type: 'category',
            boundaryGap: false,
            data: props.data.timestamps,
            axisLabel: {
                formatter: (value: string) => {
                    const date = new Date(value);
                    return date.toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                    });
                },
            },
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                formatter: (value: number) => value.toFixed(2),
            },
        },
        dataZoom: [
            {
                type: 'inside',
                start: 0,
                end: 100,
            },
            {
                start: 0,
                end: 100,
                height: 20,
                bottom: 10,
            },
        ],
        series,
    };
});

const initChart = () => {
    if (!chartRef.value) {
        return;
    }

    chartInstance.value = echarts.init(chartRef.value);
    chartInstance.value.setOption(chartOption.value);

    window.addEventListener('resize', () => {
        chartInstance.value?.resize();
    });
};

onMounted(() => {
    initChart();
});

onBeforeUnmount(() => {
    if (chartInstance.value) {
        chartInstance.value.dispose();
        chartInstance.value = undefined;
    }
});

watch(
    () => props.data,
    (newData) => {
        if (chartInstance.value && newData.timestamps.length > 0) {
            chartInstance.value.setOption(chartOption.value);
        }
    },
    { deep: true }
);

watch(
    () => props.parameters,
    (newParams, oldParams) => {
        if (chartInstance.value) {
            if (newParams.length === 0) {
                // Parameters cleared - completely clear chart
                chartInstance.value.clear();
                chartInstance.value.setOption({}, { lazyUpdate: false });
            } else if (newParams.length !== oldParams?.length || !oldParams) {
                // Parameters changed (added or removed) - force refresh
                chartInstance.value.clear();
                setTimeout(() => {
                    if (chartInstance.value) {
                        chartInstance.value.setOption(chartOption.value, { notMerge: true });
                    }
                }, 0);
            } else {
                // Parameters same, just update option
                chartInstance.value.setOption(chartOption.value);
            }
        }
    },
    { deep: true }
);
</script>

<template>
    <div ref="chartRef" class="h-[500px] w-full" />
</template>
