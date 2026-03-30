<script setup lang="ts">
import { ChevronDown, ChevronUp, RefreshCw } from 'lucide-vue-next';
import { computed, ref, toRef, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Separator } from '@/components/ui/separator';
import { useSparklineData } from '@/composables/useSparklineData';
import { DASHBOARD_PARAMETER_ORDER } from '@/types/dashboard';
import type {
    DashboardPriorityLevel,
    SensorConnectionInfo,
} from '@/types/dashboard';
import ParameterCard from './ParameterCard.vue';
import SparklineMini from './SparklineMini.vue';

interface Props {
    cerobongCode: string;
    cerobongName: string;
    cerobongStatus: 'active' | 'maintenance' | 'broken';
    cerobongStackId: string;
    readings: Record<string, { value: number; waktu: string } | null>;
    sensorConnection?: SensorConnectionInfo;
    priorityLevel?: DashboardPriorityLevel;
    defaultExpanded?: boolean;
    parameters: Array<{
        code: string;
        name: string;
        threshold: number;
        unit: string;
    }>;
}

const props = defineProps<Props>();

const isExpanded = ref(props.defaultExpanded ?? true);

const statusClass = computed(() => {
    const classes = {
        active: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-100',
        maintenance: 'border-amber-500/25 bg-amber-500/10 text-amber-100',
        broken: 'border-rose-500/25 bg-rose-500/10 text-rose-100',
    };

    return classes[props.cerobongStatus];
});

const sensorStatus = computed(
    () => props.sensorConnection?.sensor_status ?? 'unknown',
);

const sensorStatusClass = computed(() => {
    const classes = {
        connected: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-100',
        disconnected: 'border-rose-500/25 bg-rose-500/10 text-rose-100',
        unknown: 'border-slate-500/25 bg-slate-500/10 text-slate-200',
    };

    return classes[sensorStatus.value];
});

const sensorStatusText = computed(() => {
    const labels = {
        connected: 'Terhubung',
        disconnected: 'Tidak terhubung',
        unknown: 'Belum ada data',
    };

    return labels[sensorStatus.value];
});

const sensorStatusDetail = computed(() => {
    if (sensorStatus.value !== 'disconnected') {
        return null;
    }

    const staleSeconds = props.sensorConnection?.sensor_stale_seconds;
    if (staleSeconds === null || staleSeconds === undefined) {
        return null;
    }

    return `Terakhir update ${Math.floor(staleSeconds)} detik lalu`;
});

const priorityLevel = computed(() => props.priorityLevel ?? 'normal');

const priorityClasses = computed(() => {
    const classes = {
        critical:
            'border-rose-500/28 bg-[linear-gradient(145deg,rgba(47,22,30,0.96),rgba(18,17,21,0.94))] text-slate-100 shadow-[0_26px_60px_-46px_rgba(0,0,0,0.95)]',
        warning:
            'border-amber-500/24 bg-[linear-gradient(145deg,rgba(52,39,22,0.96),rgba(18,17,14,0.94))] text-slate-100 shadow-[0_26px_60px_-46px_rgba(0,0,0,0.95)]',
        normal: 'border-white/10 bg-[linear-gradient(145deg,rgba(31,35,43,0.96),rgba(15,18,24,0.94))] text-slate-100 shadow-[0_26px_60px_-46px_rgba(0,0,0,0.95)]',
    };

    return classes[priorityLevel.value];
});

const priorityBadgeClasses = computed(() => {
    const classes = {
        critical: 'border-rose-500/25 bg-rose-500/10 text-rose-100',
        warning: 'border-amber-500/25 bg-amber-500/10 text-amber-100',
        normal: 'border-[#c08a52]/30 bg-[#c08a52]/10 text-[#f4dcc0]',
    };

    return classes[priorityLevel.value];
});

const priorityLabel = computed(() => {
    const labels = {
        critical: 'Critical',
        warning: 'Warning',
        normal: 'Normal',
    };

    return labels[priorityLevel.value];
});

const parameterOrderRank = DASHBOARD_PARAMETER_ORDER.reduce<
    Record<string, number>
>((carry, code, index) => {
    carry[code] = index;

    return carry;
}, {});

const parameterList = computed(() => {
    return [...props.parameters]
        .sort((left, right) => {
            const leftRank =
                parameterOrderRank[left.code] ?? Number.MAX_SAFE_INTEGER;
            const rightRank =
                parameterOrderRank[right.code] ?? Number.MAX_SAFE_INTEGER;

            if (leftRank !== rightRank) {
                return leftRank - rightRank;
            }

            return left.code.localeCompare(right.code);
        })
        .map((param) => ({
            ...param,
            value: props.readings[param.code]?.value ?? null,
            waktu: props.readings[param.code]?.waktu ?? null,
            // Stable key: only change if parameter config changes, not value
            _stableKey: `param-${param.code}-${param.threshold}`,
        }));
});

const showMiniTrends = ref(false);
const stackId = toRef(props, 'cerobongStackId');
const parameterCodes = ref<string[]>([]);

watch(
    () => props.parameters,
    (parameters) => {
        parameterCodes.value = parameters.map((parameter) => parameter.code);
    },
    { immediate: true, deep: true },
);

const {
    sparklineData,
    loading: sparklineLoading,
    error: sparklineError,
    refreshSparkline,
} = useSparklineData(stackId, parameterCodes);

watch(showMiniTrends, async (isOpen) => {
    if (!isOpen) {
        return;
    }

    await refreshSparkline();
});

watch(isExpanded, (isOpen) => {
    if (!isOpen) {
        showMiniTrends.value = false;
    }
});

watch(
    () => props.priorityLevel,
    (nextPriorityLevel, previousPriorityLevel) => {
        if (
            nextPriorityLevel === 'critical' &&
            previousPriorityLevel !== 'critical'
        ) {
            isExpanded.value = true;
        }
    },
);
</script>

<template>
    <Collapsible
        v-model:open="isExpanded"
        class="space-y-4 rounded-[26px] border p-4 transition-colors duration-300 md:p-5"
        :class="priorityClasses"
    >
        <div class="flex items-center justify-between">
            <div>
                <p
                    class="text-[10px] font-semibold tracking-[0.18em] text-[#cda97b] uppercase"
                >
                    Cerobong Panel
                </p>
                <h2 class="mt-1 text-xl font-semibold tracking-tight">
                    {{ cerobongName }}
                </h2>
                <p class="text-sm text-slate-400">Code: {{ cerobongCode }}</p>
                <p v-if="sensorStatusDetail" class="text-xs text-rose-200">
                    {{ sensorStatusDetail }}
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <Badge variant="outline" :class="priorityBadgeClasses">
                    {{ priorityLabel }}
                </Badge>
                <Badge :class="statusClass">
                    {{ cerobongStatus.toUpperCase() }}
                </Badge>
                <Badge variant="outline" :class="sensorStatusClass">
                    {{ sensorStatusText }}
                </Badge>
                <CollapsibleTrigger as-child>
                    <Button variant="outline" size="sm">
                        <span>{{ isExpanded ? 'Collapse' : 'Expand' }}</span>
                        <ChevronUp v-if="isExpanded" class="size-4" />
                        <ChevronDown v-else class="size-4" />
                    </Button>
                </CollapsibleTrigger>
            </div>
        </div>

        <CollapsibleContent class="space-y-4">
            <Separator />

            <!-- Responsive 1-4 column grid -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <ParameterCard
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

            <Collapsible
                v-model:open="showMiniTrends"
                class="rounded-2xl border border-[#c08a52]/18 bg-white/[0.02] p-3"
            >
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-100">
                            Mini Trends
                        </p>
                        <p class="text-xs text-slate-400">
                            Secondary historical view, loaded on demand.
                        </p>
                    </div>

                    <CollapsibleTrigger as-child>
                        <Button
                            variant="outline"
                            size="sm"
                            class="border-[#c08a52]/25 bg-[#c08a52]/8 text-[#f4dcc0] hover:bg-[#c08a52]/14"
                        >
                            <span>{{ showMiniTrends ? 'Hide' : 'Show' }}</span>
                            <ChevronUp v-if="showMiniTrends" class="size-4" />
                            <ChevronDown v-else class="size-4" />
                        </Button>
                    </CollapsibleTrigger>
                </div>

                <CollapsibleContent class="mt-4 space-y-3">
                    <div class="flex items-center justify-end">
                        <Button
                            variant="ghost"
                            size="sm"
                            class="text-[#f4dcc0] hover:bg-white/5 hover:text-[#f8e9d5]"
                            :disabled="sparklineLoading"
                            @click="refreshSparkline"
                        >
                            <RefreshCw
                                class="size-4"
                                :class="sparklineLoading ? 'animate-spin' : ''"
                            />
                            Refresh mini trends
                        </Button>
                    </div>

                    <p v-if="sparklineError" class="text-xs text-rose-200">
                        Failed to load mini trends: {{ sparklineError }}
                    </p>

                    <div
                        class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4"
                    >
                        <div
                            v-for="param in parameterList"
                            :key="`${param._stableKey}-sparkline`"
                            class="rounded-xl border border-white/8 bg-black/10 p-3"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <span
                                    class="text-xs font-medium text-slate-100"
                                    >{{ param.code }}</span
                                >
                                <span class="text-xs text-slate-400">{{
                                    param.unit
                                }}</span>
                            </div>

                            <SparklineMini
                                :values="
                                    sparklineData[param.code]?.values ?? []
                                "
                            />
                        </div>
                    </div>
                </CollapsibleContent>
            </Collapsible>
        </CollapsibleContent>
    </Collapsible>
</template>
