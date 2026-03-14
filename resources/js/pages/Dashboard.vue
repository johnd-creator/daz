<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import { useDashboard } from '@/composables/useDashboard';
import { usePolling } from '@/composables/usePolling';
import DashboardCard from '@/components/dashboard/DashboardCard.vue';
import AlertCard from '@/components/dashboard/AlertCard.vue';
import CerobongGrid from '@/components/dashboard/CerobongGrid.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
];

const { summary, loading, error, refresh } = useDashboard();

// OPTIMIZED: Unified polling with refresh trigger for child components
// Increment this counter to trigger refresh in child components
const refreshTrigger = ref(0);

const refreshAll = async () => {
    await refresh();
    // Increment trigger to signal child components to refresh their data
    refreshTrigger.value++;
};

const getCerobongInfo = (cerobongCode: string) => {
    if (!summary.value?.cerobongs) {
        return {
            code: cerobongCode,
            name: cerobongCode,
            status: 'active',
            stack_id: '1',
            parameters: [],
        };
    }

    return summary.value.cerobongs[cerobongCode];
};

onMounted(async () => {
    await refreshAll();
    // OPTIMIZED: 10-second polling (50% reduction in API calls from 5-second interval)
    usePolling(refreshAll, 10000);
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-6">
            <div v-if="error" class="rounded-lg border border-red-500/50 bg-red-500/10 p-4 text-red-700 dark:text-red-400">
                Error loading dashboard: {{ error }}
            </div>

            <div v-if="loading && !summary" class="flex items-center justify-center py-12">
                <div class="text-center">
                    <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-current border-r-transparent align-[-0.125em] motion-reduce:animate-[spin_1.5s_linear_infinite]" />
                    <p class="mt-2 text-sm text-muted-foreground">Loading dashboard...</p>
                </div>
            </div>

            <template v-if="summary">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3 lg:grid-cols-5">
                    <DashboardCard
                        title="Total Cerobongs"
                        :value="summary.total_cerobongs"
                        subtitle="Active monitoring"
                        color="blue"
                        icon="🏭"
                    />

                    <DashboardCard
                        title="Active"
                        :value="summary.active_cerobongs"
                        subtitle="Currently operational"
                        color="green"
                        icon="✅"
                    />

                    <DashboardCard
                        title="Maintenance"
                        :value="summary.maintenance_cerobongs"
                        :subtitle="summary.alerts[0]?.message || 'No maintenance'"
                        color="yellow"
                        icon="🔧"
                    />

                    <DashboardCard
                        title="Total Parameters"
                        :value="summary.total_parameters"
                        subtitle="Across all cerobongs"
                        color="purple"
                        icon="📊"
                    />

                    <DashboardCard
                        title="Alerts"
                        :value="summary.alerts.length"
                        :subtitle="summary.alerts.length > 0 ? 'Active alerts' : 'No alerts'"
                        :color="summary.alerts.length > 0 ? 'red' : 'green'"
                        icon="⚠️"
                    />
                </div>

                <div class="space-y-6">
                    <div v-for="(readings, cerobongCode) in summary.latest_readings" :key="cerobongCode">
                        <CerobongGrid
                            v-if="getCerobongInfo(cerobongCode)"
                            :cerobong-code="cerobongCode"
                            :cerobong-name="getCerobongInfo(cerobongCode).name"
                            :cerobong-status="getCerobongInfo(cerobongCode).status"
                            :cerobong-stack-id="getCerobongInfo(cerobongCode).stack_id"
                            :readings="readings"
                            :parameters="getCerobongInfo(cerobongCode).parameters"
                        />
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
