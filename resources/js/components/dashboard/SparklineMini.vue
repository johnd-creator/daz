<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    values: number[];
    width?: number;
    height?: number;
}

const props = withDefaults(defineProps<Props>(), {
    width: 180,
    height: 48,
});

const hasEnoughData = computed(() => props.values.length >= 2);

const chartPoints = computed(() => {
    if (!hasEnoughData.value) {
        return '';
    }

    const min = Math.min(...props.values);
    const max = Math.max(...props.values);
    const range = max - min || 1;
    const step = props.width / Math.max(props.values.length - 1, 1);

    return props.values
        .map((value, index) => {
            const x = index * step;
            const y = props.height - ((value - min) / range) * props.height;

            return `${x},${y}`;
        })
        .join(' ');
});

const lastValueLabel = computed(() => {
    const lastValue = props.values.at(-1);

    if (lastValue === undefined) {
        return '--';
    }

    return Number(lastValue).toFixed(2);
});
</script>

<template>
    <div class="space-y-2">
        <div class="h-12 rounded bg-muted/30 p-1">
            <svg v-if="hasEnoughData" :viewBox="`0 0 ${width} ${height}`" class="h-full w-full">
                <polyline
                    :points="chartPoints"
                    fill="none"
                    stroke="currentColor"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    class="text-primary"
                />
            </svg>
            <div v-else class="flex h-full items-center justify-center text-[11px] text-muted-foreground">
                Not enough data
            </div>
        </div>

        <p class="text-xs text-muted-foreground">
            Latest: <span class="font-medium text-foreground">{{ lastValueLabel }}</span>
        </p>
    </div>
</template>
