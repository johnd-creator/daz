<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted } from 'vue';
import { useRawDashboard } from '@/composables/useDashboard';
import { usePolling } from '@/composables/usePolling';
import AppLayout from '@/layouts/AppLayout.vue';
import { raw } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import { DASHBOARD_PARAMETER_ORDER } from '@/types/dashboard';
import type { RawParameterValue } from '@/types/dashboard';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Raw Data', href: raw() }];

const { summary, loading, error, refresh } = useRawDashboard();

const parameterOrderRank = DASHBOARD_PARAMETER_ORDER.reduce<
    Record<string, number>
>((carry, code, index) => {
    carry[code] = index;

    return carry;
}, {});

const getCerobongInfo = (cerobongCode: string) => {
    if (!summary.value?.cerobongs) {
        return {
            code: cerobongCode,
            name: cerobongCode,
            status: 'active',
            parameters: [],
        };
    }

    return (
        summary.value.cerobongs.find((c: any) => c.code === cerobongCode) || {
            code: cerobongCode,
            name: cerobongCode,
            status: 'active',
            parameters: [],
        }
    );
};

const getOrderedReadings = (
    cerobongCode: string,
    readings: Record<string, RawParameterValue | null>,
) => {
    const dashboardParameterCodes = getCerobongInfo(cerobongCode).parameters.map(
        (parameter: { code: string }) => parameter.code,
    );
    const readingParameterCodes = Object.keys(readings);
    const orderedCodes = Array.from(
        new Set([...dashboardParameterCodes, ...readingParameterCodes]),
    );

    return orderedCodes
        .sort((leftCode, rightCode) => {
        const leftRank =
            parameterOrderRank[leftCode] ?? Number.MAX_SAFE_INTEGER;
        const rightRank =
            parameterOrderRank[rightCode] ?? Number.MAX_SAFE_INTEGER;

        if (leftRank !== rightRank) {
            return leftRank - rightRank;
        }

        return leftCode.localeCompare(rightCode);
        })
        .map((parameterCode) => [parameterCode, readings[parameterCode] ?? null] as const);
};

onMounted(async () => {
    await refresh();
    usePolling(refresh, 5000);
});
</script>

<template>
    <Head title="Raw vs Corrected Data" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">
                        Raw vs Corrected Sensor Data
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Comparison of raw sensor values vs corrected (final)
                        values
                    </p>
                </div>
            </div>

            <!-- Error State -->
            <div
                v-if="error"
                class="rounded-lg border border-red-500/50 bg-red-500/10 p-4 text-red-700 dark:text-red-400"
            >
                Error loading dashboard: {{ error }}
            </div>

            <!-- Loading State -->
            <div
                v-if="loading && !summary"
                class="flex items-center justify-center py-12"
            >
                <div class="text-center">
                    <div
                        class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-current border-r-transparent align-[-0.125em] motion-reduce:animate-[spin_1.5s_linear_infinite]"
                    />
                    <p class="mt-2 text-sm text-muted-foreground">
                        Loading dashboard...
                    </p>
                </div>
            </div>

            <!-- Two-column layout for each cerobong -->
            <template v-if="summary">
                <div
                    v-for="(readings, cerobongCode) in summary.readings"
                    :key="cerobongCode"
                    class="space-y-4"
                >
                    <div class="rounded-lg border bg-card p-4">
                        <div class="mb-4 flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-semibold">
                                    {{ getCerobongInfo(cerobongCode).name }}
                                </h2>
                                <p class="text-sm text-muted-foreground">
                                    {{ cerobongCode }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="{
                                        'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200':
                                            getCerobongInfo(cerobongCode)
                                                .status === 'active',
                                        'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200':
                                            getCerobongInfo(cerobongCode)
                                                .status === 'maintenance',
                                        'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200':
                                            getCerobongInfo(cerobongCode)
                                                .status === 'broken',
                                    }"
                                >
                                    {{ getCerobongInfo(cerobongCode).status }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <!-- Raw Values Column -->
                            <div
                                class="space-y-2 rounded-lg border bg-blue-50/50 p-4 dark:bg-blue-950/50"
                            >
                                <h3
                                    class="font-semibold text-blue-700 dark:text-blue-300"
                                >
                                    Raw Values
                                </h3>
                                <p class="mb-3 text-xs text-muted-foreground">
                                    Direct sensor readings
                                </p>
                                <div class="space-y-2">
                                    <div
                                        v-for="[
                                            param,
                                            value,
                                        ] in getOrderedReadings(cerobongCode, readings)"
                                        :key="`${param}-raw`"
                                        class="flex justify-between border-b border-blue-200/50 py-2 last:border-0 dark:border-blue-900/50"
                                    >
                                        <span class="font-medium">{{
                                            param
                                        }}</span>
                                        <span
                                            v-if="
                                                value &&
                                                value.value_raw !== null
                                            "
                                            class="font-mono text-blue-700 dark:text-blue-300"
                                            >{{ value.value_raw }}</span
                                        >
                                        <span
                                            v-else-if="
                                                value?.transformation_status ===
                                                'failed'
                                            "
                                            class="font-mono text-red-700 dark:text-red-300"
                                            >FAILED</span
                                        >
                                        <span
                                            v-else
                                            class="text-muted-foreground"
                                            >—</span
                                        >
                                    </div>
                                </div>
                            </div>

                            <!-- Corrected Values Column -->
                            <div
                                class="space-y-2 rounded-lg border bg-green-50/50 p-4 dark:bg-green-950/50"
                            >
                                <h3
                                    class="font-semibold text-green-700 dark:text-green-300"
                                >
                                    Corrected Values
                                </h3>
                                <p class="mb-3 text-xs text-muted-foreground">
                                    After normalization & correction
                                </p>
                                <div class="space-y-2">
                                    <div
                                        v-for="[
                                            param,
                                            value,
                                        ] in getOrderedReadings(cerobongCode, readings)"
                                        :key="`${param}-final`"
                                        class="flex justify-between border-b border-green-200/50 py-2 last:border-0 dark:border-green-900/50"
                                    >
                                        <span class="font-medium">{{
                                            param
                                        }}</span>
                                        <span
                                            v-if="
                                                value &&
                                                value.value_final !== null
                                            "
                                            class="font-mono text-green-700 dark:text-green-300"
                                            >{{ value.value_final }}</span
                                        >
                                        <span
                                            v-else-if="
                                                value?.transformation_status ===
                                                'failed'
                                            "
                                            class="font-mono text-red-700 dark:text-red-300"
                                            >FAILED</span
                                        >
                                        <span
                                            v-else
                                            class="text-muted-foreground"
                                            >—</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
