<script setup lang="ts">
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Heading } from '@/components/ui/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import DailyReport from '@/components/reports/DailyReport.vue';
import MonthlyReport from '@/components/reports/MonthlyReport.vue';
import ViolationReport from '@/components/reports/ViolationReport.vue';
import DataExport from '@/components/reports/DataExport.vue';

const activeTab = ref('daily');

const breadcrumbs = [
    { title: 'Reports', href: '/reports' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-6">
            <Heading title="Reports" description="Generate and export reports" />

            <Tabs v-model="activeTab" class="w-full">
                <TabsList class="grid w-full grid-cols-4">
                    <TabsTrigger value="daily">Daily Report</TabsTrigger>
                    <TabsTrigger value="monthly">Monthly Report</TabsTrigger>
                    <TabsTrigger value="violations">Violations</TabsTrigger>
                    <TabsTrigger value="export">Data Export</TabsTrigger>
                </TabsList>

                <TabsContent value="daily" class="mt-6">
                    <DailyReport />
                </TabsContent>

                <TabsContent value="monthly" class="mt-6">
                    <MonthlyReport />
                </TabsContent>

                <TabsContent value="violations" class="mt-6">
                    <ViolationReport />
                </TabsContent>

                <TabsContent value="export" class="mt-6">
                    <DataExport />
                </TabsContent>
            </Tabs>
        </div>
    </AppLayout>
</template>
