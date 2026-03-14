<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, Layers3 } from 'lucide-vue-next';
import { computed, onMounted } from 'vue';
import type { Component } from 'vue';
import CerobongGrid from '@/components/dashboard/CerobongGrid.vue';
import DashboardCard from '@/components/dashboard/DashboardCard.vue';
import { useDashboard } from '@/composables/useDashboard';
import { usePolling } from '@/composables/usePolling';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import type { CerobongInfo, DashboardPriorityLevel } from '@/types/dashboard';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
];

const { metadata, live, loading, liveRefreshing, error, refreshAll, refreshLive } = useDashboard();

interface DashboardCerobongInfo extends Omit<CerobongInfo, 'status'> {
    status: 'active' | 'maintenance' | 'broken';
}

interface CerobongListItem {
    code: string;
    info: DashboardCerobongInfo;
    priorityLevel: DashboardPriorityLevel;
    defaultExpanded: boolean;
}

interface TopMetricCard {
    id: string;
    title: string;
    value: number | string;
    secondaryValue?: string;
    helperText: string;
    subtitle?: string;
    priorityLevel: DashboardPriorityLevel;
    statusLabel?: string;
    icon?: Component;
}

const normalizeStatus = (status: string): 'active' | 'maintenance' | 'broken' => {
    if (status === 'maintenance' || status === 'broken') {
        return status;
    }

    return 'active';
};

const getPriorityRank = (priorityLevel: DashboardPriorityLevel): number => {
    const rank: Record<DashboardPriorityLevel, number> = {
        critical: 0,
        warning: 1,
        normal: 2,
    };

    return rank[priorityLevel];
};

const isFeedDegraded = computed(() => live.value?.meta.data_status === 'degraded');

const disconnectedCount = computed(() => {
    if (!live.value) {
        return 0;
    }

    return Object.values(live.value.sensor_status_by_cerobong).filter((sensor) => sensor.sensor_status === 'disconnected').length;
});

const unknownSensorCount = computed(() => {
    if (!live.value) {
        return 0;
    }

    return Object.values(live.value.sensor_status_by_cerobong).filter((sensor) => sensor.sensor_status === 'unknown').length;
});

const connectedCount = computed(() => {
    if (!metadata.value) {
        return 0;
    }

    return Math.max(metadata.value.total_cerobongs - disconnectedCount.value - unknownSensorCount.value, 0);
});

const connectivityPercentage = computed(() => {
    if (!metadata.value || metadata.value.total_cerobongs === 0) {
        return 0;
    }

    return Math.round((connectedCount.value / metadata.value.total_cerobongs) * 100);
});

const operationalCoveragePercentage = computed(() => {
    if (!metadata.value || !live.value || metadata.value.total_cerobongs === 0) {
        return 0;
    }

    return Math.round((live.value.active_cerobongs / metadata.value.total_cerobongs) * 100);
});

const commandStripFeedState = computed(() => {
    if (isFeedDegraded.value) {
        return {
            label: 'Feed Degraded',
            className: 'border-amber-500/30 bg-amber-500/10 text-amber-100',
        };
    }

    return {
        label: 'Feed Stable',
        className: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-100',
    };
});

const commandStripPollingState = computed(() => {
    if (liveRefreshing.value) {
        return {
            label: 'Syncing',
            className: 'border-sky-500/30 bg-sky-500/10 text-sky-100',
        };
    }

    return {
        label: '5s Polling',
        className: 'border-[#c08a52]/30 bg-[#c08a52]/10 text-[#f4dcc0]',
    };
});

const cerobongList = computed<CerobongListItem[]>(() => {
    if (!metadata.value?.cerobongs) {
        return [];
    }

    const alertSet = new Set((live.value?.alerts ?? []).map((alert) => alert.cerobong));
    const sensorMap = live.value?.sensor_status_by_cerobong ?? {};

    return Object.entries(metadata.value.cerobongs)
        .map(([code, info]) => {
            const normalizedStatus = normalizeStatus(info.status);
            const sensorStatus = sensorMap[code]?.sensor_status ?? 'unknown';
            const hasAlert = alertSet.has(code) || normalizedStatus === 'maintenance' || normalizedStatus === 'broken';

            let priorityLevel: DashboardPriorityLevel = 'normal';

            if (sensorStatus === 'disconnected' || normalizedStatus === 'broken') {
                priorityLevel = 'critical';
            } else if (hasAlert || sensorStatus === 'unknown') {
                priorityLevel = 'warning';
            }

            return {
                code,
                info: {
                    ...info,
                    status: normalizedStatus,
                },
                priorityLevel,
                defaultExpanded: priorityLevel !== 'normal',
            };
        })
        .sort((left, right) => {
            const byPriority = getPriorityRank(left.priorityLevel) - getPriorityRank(right.priorityLevel);

            if (byPriority !== 0) {
                return byPriority;
            }

            return left.code.localeCompare(right.code);
        });
});

const criticalCerobongCount = computed(() => {
    return cerobongList.value.filter((cerobong) => cerobong.priorityLevel === 'critical').length;
});

const warningCerobongCount = computed(() => {
    return cerobongList.value.filter((cerobong) => cerobong.priorityLevel === 'warning').length;
});

const topMetricCards = computed<TopMetricCard[]>(() => {
    if (!metadata.value || !live.value) {
        return [];
    }

    return [
        {
            id: 'alerts',
            title: 'Alerts',
            value: live.value.alerts.length,
            secondaryValue: 'Alarm count',
            helperText: live.value.alerts.length > 0 ? 'Attention required on active stacks.' : 'No active alarms.',
            icon: AlertTriangle,
            priorityLevel: live.value.alerts.length > 0 ? ('critical' as DashboardPriorityLevel) : ('normal' as DashboardPriorityLevel),
            statusLabel: live.value.alerts.length > 0 ? 'Critical' : 'Stable',
        },
        {
            id: 'connectivity',
            title: 'Sensor Connectivity',
            value: `${connectivityPercentage.value}%`,
            secondaryValue: `${connectedCount.value}/${metadata.value.total_cerobongs} connected`,
            helperText: disconnectedCount.value > 0
                ? `${disconnectedCount.value} disconnected, ${unknownSensorCount.value} unknown.`
                : unknownSensorCount.value > 0
                    ? `${unknownSensorCount.value} stack awaiting sensor confirmation.`
                    : 'All instrument feeds are reporting inside SLA.',
            subtitle: 'Live stack reachability',
            priorityLevel: disconnectedCount.value > 0
                ? ('critical' as DashboardPriorityLevel)
                : unknownSensorCount.value > 0
                    ? ('warning' as DashboardPriorityLevel)
                    : ('normal' as DashboardPriorityLevel),
            statusLabel: disconnectedCount.value > 0 ? 'Critical' : unknownSensorCount.value > 0 ? 'Warning' : 'Connected',
        },
        {
            id: 'active-units',
            title: 'Active Units',
            value: live.value.active_cerobongs,
            secondaryValue: `${live.value.active_cerobongs} stack online`,
            helperText: 'Realtime operating stacks currently sending valid readings.',
            icon: CheckCircle2,
            priorityLevel: 'normal' as DashboardPriorityLevel,
            statusLabel: 'Operational',
        },
        {
            id: 'parameters',
            title: 'Signals',
            value: metadata.value.total_parameters,
            secondaryValue: 'Tracked parameters',
            helperText: 'Parameters under watch across all active stacks.',
            icon: Layers3,
            priorityLevel: 'normal' as DashboardPriorityLevel,
            statusLabel: 'Monitoring',
        },
        {
            id: 'operations',
            title: 'Operational Coverage',
            value: `${operationalCoveragePercentage.value}%`,
            secondaryValue: `${live.value.active_cerobongs}/${metadata.value.total_cerobongs} active`,
            helperText: live.value.maintenance_cerobongs > 0 || live.value.broken_cerobongs > 0
                ? `${live.value.maintenance_cerobongs} maintenance, ${live.value.broken_cerobongs} broken.`
                : 'All units are running in active mode.',
            subtitle: 'Production-ready units',
            priorityLevel: live.value.maintenance_cerobongs > 0 || live.value.broken_cerobongs > 0
                ? ('warning' as DashboardPriorityLevel)
                : ('normal' as DashboardPriorityLevel),
            statusLabel: live.value.maintenance_cerobongs > 0 || live.value.broken_cerobongs > 0 ? 'Warning' : 'Operational',
        },
    ];
});

onMounted(async () => {
    await refreshAll();
    usePolling(refreshLive, 5000);
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs" chrome-variant="dashboard-premium">
        <div class="relative overflow-hidden px-4 pb-5 pt-4 text-slate-100 md:px-5 md:pb-6">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(192,138,82,0.11),transparent_24%),radial-gradient(circle_at_bottom_right,rgba(13,148,136,0.07),transparent_24%)]" />
            <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-linear-to-b from-[#f0d7b4]/[0.025] to-transparent" />

            <div class="relative z-10 flex h-full flex-1 flex-col gap-5 overflow-x-auto">
                <div v-if="error && (!metadata || !live)" class="rounded-2xl border border-rose-500/35 bg-rose-500/10 p-4 text-rose-100">
                    Error loading dashboard: {{ error }}
                </div>

                <div v-if="loading && (!metadata || !live)" class="flex items-center justify-center py-16">
                    <div class="text-center">
                        <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-[#f1d5b0] border-r-transparent align-[-0.125em] motion-reduce:animate-[spin_1.5s_linear_infinite]" />
                        <p class="mt-3 text-sm text-slate-400">Loading dashboard...</p>
                    </div>
                </div>

                <template v-if="metadata && live">
                    <section class="space-y-4">
                        <div class="rounded-[30px] border border-white/8 bg-[linear-gradient(145deg,rgba(27,31,39,0.96),rgba(11,15,20,0.95))] p-5 shadow-[0_30px_72px_-48px_rgba(0,0,0,0.96)]">
                            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                                <div class="max-w-3xl">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#cda97b]">Operator Command Strip</p>
                                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-50">Realtime Monitoring Deck</h1>
                                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-400">
                                        Premium operator view untuk membaca critical, warning, dan normal state dalam satu layar tanpa noise visual berlebihan.
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 text-xs xl:max-w-[34rem] xl:justify-end">
                                    <span class="inline-flex items-center rounded-full border border-white/8 bg-white/[0.03] px-2.5 py-1 font-medium tracking-[0.05em] text-slate-300">
                                        Last update {{ new Date(live.last_updated).toLocaleTimeString() }}
                                    </span>
                                    <span
                                        v-if="live.maintenance_cerobongs > 0"
                                        class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 font-medium tracking-[0.05em] text-amber-100"
                                    >
                                        Maintenance {{ live.maintenance_cerobongs }} unit
                                    </span>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 font-medium tracking-[0.05em]" :class="commandStripFeedState.className">
                                        {{ commandStripFeedState.label }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-1 font-medium tracking-[0.05em]" :class="commandStripPollingState.className">
                                        {{ commandStripPollingState.label }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full border border-rose-500/30 bg-rose-500/10 px-2.5 py-1 font-medium tracking-[0.05em] text-rose-100">
                                        Critical {{ criticalCerobongCount }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 font-medium tracking-[0.05em] text-amber-100">
                                        Warning {{ warningCerobongCount }}
                                    </span>
                                </div>
                            </div>

                            <div
                                v-if="isFeedDegraded || error"
                                class="mt-4 rounded-2xl border border-amber-500/18 bg-[linear-gradient(135deg,rgba(120,81,29,0.14),rgba(34,24,15,0.16))] px-4 py-3 text-sm text-amber-100"
                            >
                                <p v-if="isFeedDegraded">Sensor feed unavailable from qdb. Monitoring tetap online dengan retry otomatis tiap 5 detik.</p>
                                <p v-if="error" class="mt-1 text-rose-100/90">Runtime issue: {{ error }}</p>
                            </div>
                        </div>

                        <div class="grid auto-cols-[minmax(210px,1fr)] grid-flow-col gap-3 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            <div v-for="metric in topMetricCards" :key="metric.id" class="h-full min-w-[210px] snap-start">
                                <DashboardCard
                                    :title="metric.title"
                                    :value="metric.value"
                                    :secondary-value="metric.secondaryValue"
                                    :helper-text="metric.helperText"
                                    :subtitle="metric.subtitle"
                                    :icon="metric.icon"
                                    :priority-level="metric.priorityLevel"
                                    :status-label="metric.statusLabel"
                                    metric-variant="top-metric"
                                    surface-variant="instrument"
                                    card-variant="compact"
                                />
                            </div>
                        </div>
                    </section>

                    <section class="relative overflow-hidden rounded-[32px] border border-[#43202b]/80 bg-[linear-gradient(180deg,rgba(37,11,22,0.92),rgba(10,12,20,0.96))] p-5 shadow-[0_40px_100px_-68px_rgba(0,0,0,0.95)] md:p-6">
                        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_left,rgba(165,32,65,0.16),transparent_28%),radial-gradient(circle_at_bottom_right,rgba(192,138,82,0.08),transparent_20%)]" />
                        <div class="relative z-10">
                            <TransitionGroup name="cerobong" tag="div" class="space-y-4">
                                <div
                                    v-for="(cerobong, index) in cerobongList"
                                    :key="cerobong.code"
                                    :style="{ transitionDelay: `${index * 35}ms` }"
                                >
                                    <CerobongGrid
                                        :cerobong-code="cerobong.code"
                                        :cerobong-name="cerobong.info.name"
                                        :cerobong-status="cerobong.info.status"
                                        :cerobong-stack-id="cerobong.info.stack_id"
                                        :readings="live.latest_readings[cerobong.code] ?? {}"
                                        :sensor-connection="live.sensor_status_by_cerobong[cerobong.code]"
                                        :parameters="cerobong.info.parameters"
                                        :priority-level="cerobong.priorityLevel"
                                        :default-expanded="cerobong.defaultExpanded"
                                    />
                                </div>
                            </TransitionGroup>
                        </div>
                    </section>
                </template>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.cerobong-enter-active,
.cerobong-leave-active {
    transition: opacity 0.24s ease, transform 0.24s ease;
}

.cerobong-enter-from,
.cerobong-leave-to {
    opacity: 0;
    transform: translateY(8px);
}

.cerobong-move {
    transition: transform 0.24s ease;
}
</style>
