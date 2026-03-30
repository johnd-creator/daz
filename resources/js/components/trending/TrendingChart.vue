<script setup lang="ts">
import { CanvasRenderer } from 'echarts/renderers';
import {
    DataZoomComponent,
    GridComponent,
    LegendComponent,
    TooltipComponent,
    type DataZoomComponentOption,
    type GridComponentOption,
    type LegendComponentOption,
    type TooltipComponentOption,
} from 'echarts/components';
import { LineChart, type LineSeriesOption } from 'echarts/charts';
import { init, use, type ComposeOption, type ECharts, type SetOptionOpts } from 'echarts/core';
import type { EChartsOption } from 'echarts';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { TrendSeries } from '@/types/trending';

use([
    CanvasRenderer,
    TooltipComponent,
    LegendComponent,
    GridComponent,
    DataZoomComponent,
    LineChart,
]);

type TrendingChartOption = ComposeOption<
    | TooltipComponentOption
    | LegendComponentOption
    | GridComponentOption
    | DataZoomComponentOption
    | LineSeriesOption
>;

interface Props {
    data: TrendSeries[];
    loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const chartRef = ref<HTMLDivElement>();
const chartInstance = ref<ECharts>();

const chartOption = computed<TrendingChartOption>(() => {
    if (props.data.length === 0) {
        return {};
    }

    const series: LineSeriesOption[] = props.data
        .filter(seriesItem => seriesItem.points.length > 0)
        .map(seriesItem => ({
            name: seriesItem.name,
            type: 'line',
            data: seriesItem.points.map(point => [point.timestamp, point.value]),
            smooth: true,
            symbol: 'circle',
            symbolSize: 4,
            lineStyle: {
                width: 2,
            },
            itemStyle: {
                color: seriesItem.color,
            },
            emphasis: {
                focus: 'series',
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
                    const seriesItem = props.data.find(item => item.name === param.seriesName);
                    const unit = seriesItem?.unit ?? '';
                    const value = Array.isArray(param.value) ? param.value[1] : param.value;
                    tooltip += `
                        <div class="flex items-center justify-between gap-4">
                            <span class="flex items-center gap-2">
                                <span class="inline-block w-3 h-3 rounded-full" style="background-color: ${param.color}"></span>
                                ${param.seriesName}:
                            </span>
                            <span class="font-semibold">${value} ${unit}</span>
                        </div>
                    `;
                });

                return tooltip;
            },
        },
        legend: {
            data: props.data.map(seriesItem => seriesItem.name),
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
            type: 'time',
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

const chartSetOptions: SetOptionOpts = { notMerge: true };

const initChart = () => {
    if (!chartRef.value) {
        return;
    }

    chartInstance.value = init(chartRef.value);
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
        if (!chartInstance.value) {
            return;
        }

        if (newData.length === 0) {
            chartInstance.value.clear();

            return;
        }

        chartInstance.value.setOption(chartOption.value, chartSetOptions);
    },
    { deep: true }
);
</script>

<template>
    <div ref="chartRef" class="h-[500px] w-full" />
</template>
