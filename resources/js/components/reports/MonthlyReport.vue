<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useReports } from '@/composables/useReports';
import type { MonthlyReportData } from '@/composables/useReports';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

const { loading, fetchMonthlyReport } = useReports();

const currentMonth = ref(new Date().getMonth() + 1);
const currentYear = ref(new Date().getFullYear());
const selectedStackId = ref<number | undefined>(undefined);
const reportData = ref<MonthlyReportData | null>(null);

const generateReport = async () => {
    try {
        reportData.value = await fetchMonthlyReport(currentMonth.value, currentYear.value, selectedStackId.value);
    } catch (error) {
        console.error('Failed to generate report:', error);
    }
};

onMounted(() => {
    generateReport();
});

const monthNames = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];
</script>

<template>
    <div class="space-y-6">
        <!-- Filters -->
        <Card>
            <CardHeader>
                <CardTitle class="text-base">Report Filters</CardTitle>
                <CardDescription>Select month, year, and cerobong for the report</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="flex gap-4 items-end">
                    <div class="grid gap-2">
                        <Label for="month">Month</Label>
                        <Select v-model="currentMonth">
                            <SelectTrigger id="month" class="w-[180px]">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="(name, index) in monthNames" :key="index" :value="index + 1">
                                    {{ name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="year">Year</Label>
                        <Select v-model="currentYear">
                            <SelectTrigger id="year" class="w-[120px]">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="year in [currentYear - 1, currentYear, currentYear + 1]" :key="year" :value="year">
                                    {{ year }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="stack">Cerobong</Label>
                        <Select v-model="selectedStackId">
                            <SelectTrigger id="stack" class="w-[200px]">
                                <SelectValue placeholder="All Cerobongs" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="undefined">All Cerobongs</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <Button @click="generateReport" :disabled="loading">
                        {{ loading ? 'Generating...' : 'Generate Report' }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Summary -->
        <div v-if="reportData" class="grid gap-4 md:grid-cols-3">
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Total Parameters</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ reportData.summary.total_parameters }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Violation Days</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold" :class="reportData.summary.total_violation_days > 0 ? 'text-red-600' : 'text-green-600'">
                        {{ reportData.summary.total_violation_days }}
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Period</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ monthNames[currentMonth - 1] }} {{ currentYear }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Monthly Statistics -->
        <Card v-if="reportData">
            <CardHeader>
                <CardTitle class="text-base">Monthly Statistics</CardTitle>
                <CardDescription>Aggregated data for the selected period</CardDescription>
            </CardHeader>
            <CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Cerobong</TableHead>
                            <TableHead>Parameter</TableHead>
                            <TableHead class="text-right">Monthly Avg</TableHead>
                            <TableHead class="text-right">Monthly Max</TableHead>
                            <TableHead class="text-right">Monthly Min</TableHead>
                            <TableHead class="text-right">Violation Days</TableHead>
                            <TableHead class="text-right">Compliance</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="(stat, index) in reportData.monthly_stats" :key="index">
                            <TableCell>{{ stat.cerobong }}</TableCell>
                            <TableCell>{{ stat.parameter }}</TableCell>
                            <TableCell class="text-right">{{ stat.monthly_average }} {{ stat.unit }}</TableCell>
                            <TableCell class="text-right">{{ stat.monthly_max }} {{ stat.unit }}</TableCell>
                            <TableCell class="text-right">{{ stat.monthly_min }} {{ stat.unit }}</TableCell>
                            <TableCell class="text-right">
                                <span :class="stat.violation_days > 0 ? 'text-red-600 font-semibold' : ''">
                                    {{ stat.violation_days }}
                                </span>
                            </TableCell>
                            <TableCell class="text-right">
                                <span :class="stat.compliance_percentage >= 95 ? 'text-green-600' : 'text-orange-600'">
                                    {{ stat.compliance_percentage }}%
                                </span>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Daily Trends -->
        <Card v-if="reportData && reportData.daily_trends.length > 0">
            <CardHeader>
                <CardTitle class="text-base">Daily Trends</CardTitle>
                <CardDescription>Day-by-day breakdown</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-2 max-h-[400px] overflow-y-auto">
                    <div v-for="(trend, index) in reportData.daily_trends.slice(0, 50)" :key="index" class="flex items-center justify-between text-sm py-2 border-b">
                        <div class="flex items-center gap-4">
                            <span class="text-muted-foreground w-24">{{ trend.date }}</span>
                            <span class="w-32">{{ trend.cerobong }}</span>
                            <span class="w-24">{{ trend.parameter }}</span>
                        </div>
                        <div class="flex items-center gap-6 text-right">
                            <span class="w-20">Avg: {{ trend.average }}</span>
                            <span class="w-20">Max: {{ trend.max }}</span>
                            <span class="w-20">Min: {{ trend.min }}</span>
                        </div>
                    </div>
                </div>
                <p v-if="reportData.daily_trends.length > 50" class="text-xs text-muted-foreground mt-2">
                    Showing first 50 of {{ reportData.daily_trends.length }} trends
                </p>
            </CardContent>
        </Card>

        <!-- Empty State -->
        <Card v-if="!loading && !reportData">
            <CardContent class="py-12 text-center">
                <p class="text-muted-foreground">Generate a report to see data</p>
            </CardContent>
        </Card>
    </div>
</template>
