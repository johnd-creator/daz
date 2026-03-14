<script setup lang="ts">
import { FileSpreadsheet, FileDown, Loader2 } from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { ReportFilters } from '@/composables/useReports';
import { useReports } from '@/composables/useReports';

const { loading, exportCsv, exportExcel } = useReports();

const exportFormat = ref<'csv' | 'excel'>('csv');
const exportInProgress = ref(false);

const filters = ref<ReportFilters>({
    start_date: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
    end_date: new Date().toISOString().split('T')[0],
    stack_id: undefined,
    parameter_code: undefined,
    aggregation: '5min',
});

const handleExport = async () => {
    exportInProgress.value = true;

    try {
        if (exportFormat.value === 'csv') {
            await exportCsv(filters.value);
        } else {
            await exportExcel(filters.value);
        }
    } catch (error) {
        console.error('Export failed:', error);
    } finally {
        exportInProgress.value = false;
    }
};

const aggregationOptions = [
    { value: 'raw', label: 'Raw Data (Every second)' },
    { value: '5min', label: '5-Minute Aggregation' },
    { value: 'hourly', label: 'Hourly Aggregation' },
    { value: 'daily', label: 'Daily Aggregation' },
];
</script>

<template>
    <div class="space-y-6">
        <Card>
            <CardHeader>
                <CardTitle class="text-base">Data Export</CardTitle>
                <CardDescription>Export sensor data to CSV or Excel for analysis</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-6">
                    <!-- Date Range -->
                    <div class="space-y-2">
                        <Label>Date Range</Label>
                        <div class="flex gap-4">
                            <div class="grid gap-2 flex-1">
                                <Label for="start_date" class="text-sm text-muted-foreground">Start Date</Label>
                                <Input
                                    id="start_date"
                                    v-model="filters.start_date"
                                    type="date"
                                />
                            </div>
                            <div class="grid gap-2 flex-1">
                                <Label for="end_date" class="text-sm text-muted-foreground">End Date</Label>
                                <Input
                                    id="end_date"
                                    v-model="filters.end_date"
                                    type="date"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="stack">Cerobong</Label>
                            <Select v-model="filters.stack_id">
                                <SelectTrigger id="stack">
                                    <SelectValue placeholder="All Cerobongs" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="undefined">All Cerobongs</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="grid gap-2">
                            <Label for="parameter">Parameter</Label>
                            <Select v-model="filters.parameter_code">
                                <SelectTrigger id="parameter">
                                    <SelectValue placeholder="All Parameters" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem :value="undefined">All Parameters</SelectItem>
                                    <SelectItem value="SO2">SO2</SelectItem>
                                    <SelectItem value="NOx">NOx</SelectItem>
                                    <SelectItem value="O2">O2</SelectItem>
                                    <SelectItem value="PM">PM</SelectItem>
                                    <SelectItem value="Hg">Hg</SelectItem>
                                    <SelectItem value="CO2">CO2</SelectItem>
                                    <SelectItem value="Flow">Flow</SelectItem>
                                    <SelectItem value="Temp">Temperature</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <!-- Aggregation -->
                    <div class="grid gap-2">
                        <Label for="aggregation">Aggregation Level</Label>
                        <Select v-model="filters.aggregation">
                            <SelectTrigger id="aggregation">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="option in aggregationOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="text-xs text-muted-foreground">
                            Choose how to aggregate the data. Raw data contains every reading, while aggregation levels combine multiple readings.
                        </p>
                    </div>

                    <!-- Export Format -->
                    <div class="grid gap-2">
                        <Label>Export Format</Label>
                        <div class="flex gap-4">
                            <div class="flex items-center gap-2">
                                <input
                                    id="csv"
                                    v-model="exportFormat"
                                    type="radio"
                                    value="csv"
                                    class="h-4 w-4"
                                />
                                <Label for="csv" class="cursor-pointer">CSV</Label>
                            </div>
                            <div class="flex items-center gap-2">
                                <input
                                    id="excel"
                                    v-model="exportFormat"
                                    type="radio"
                                    value="excel"
                                    class="h-4 w-4"
                                />
                                <Label for="excel" class="cursor-pointer">Excel (XLSX)</Label>
                            </div>
                        </div>
                    </div>

                    <!-- Export Button -->
                    <div class="flex items-center gap-4 pt-4">
                        <Button
                            @click="handleExport"
                            :disabled="exportInProgress || loading"
                            size="lg"
                        >
                            <FileSpreadheet v-if="!exportInProgress" class="mr-2 h-5 w-5" />
                            <Loader2 v-else class="mr-2 h-5 w-5 animate-spin" />
                            {{ exportInProgress ? 'Exporting...' : `Export as ${exportFormat.toUpperCase()}` }}
                        </Button>
                        <p v-if="exportInProgress" class="text-sm text-muted-foreground">
                            Preparing your file... This may take a moment for large datasets.
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Info Cards -->
        <div class="grid gap-4 md:grid-cols-3">
            <Card>
            <CardHeader>
                <CardTitle class="text-sm font-medium">Raw Data</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-sm text-muted-foreground">
                    Contains every sensor reading recorded every second. Best for detailed analysis but file sizes can be very large.
                </p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader>
                <CardTitle class="text-sm font-medium">Aggregated Data</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-sm text-muted-foreground">
                    Data combined over time periods (5min, hourly, daily). Good for trend analysis and reporting.
                </p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader>
                <CardTitle class="text-sm font-medium">Export Tips</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="text-sm text-muted-foreground">
                    For large date ranges, use hourly or daily aggregation to reduce file size and processing time.
                </p>
            </CardContent>
        </Card>
    </div>
    </div>
</template>
