<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import GaugeParameterCard from './GaugeParameterCard.vue';

interface Props {
    cerobongCode: string;
    cerobongName: string;
    cerobongStatus: 'active' | 'maintenance' | 'broken';
    cerobongStackId: string;
    readings: Record<string, { value: number; waktu: string } | null>;
    parameters: Array<{
        code: string;
        name: string;
        threshold: number;
        unit: string;
    }>;
}

const props = defineProps<Props>();

const statusClass = computed(() => {
    const classes = {
        active: 'bg-green-500/10 text-green-700 dark:text-green-400',
        maintenance: 'bg-yellow-500/10 text-yellow-700 dark:text-yellow-400',
        broken: 'bg-red-500/10 text-red-700 dark:text-red-400',
    };

    return classes[props.cerobongStatus];
});

const parameterList = computed(() => {
    return props.parameters.map(param => ({
        ...param,
        value: props.readings[param.code]?.value ?? null,
        waktu: props.readings[param.code]?.waktu ?? null,
        // Stable key: only change if parameter config changes, not value
        _stableKey: `param-${param.code}-${param.threshold}`,
    }));
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold">{{ cerobongName }}</h2>
                <p class="text-sm text-muted-foreground">Code: {{ cerobongCode }}</p>
            </div>
            <Badge :class="statusClass">
                {{ cerobongStatus.toUpperCase() }}
            </Badge>
        </div>

        <Separator />

        <!-- Responsive 1-4 column grid -->
        <div class="grid grid-cols-1 md:grid-cols-4 xl:grid-cols-4 gap-4">
            <GaugeParameterCard
                v-for="param in parameterList"
                :key="param._stableKey"
                :code="param.code"
                :name="param.name"
                :value="param.value"
                :unit="param.unit"
                :threshold="param.threshold"
                :waktu="param.waktu"
            />
        </div>
    </div>
</template>
