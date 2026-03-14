<script setup lang="ts">
import { AlertTriangle, FileDown } from 'lucide-vue-next';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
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
import type { ReportFilters, ViolationData } from '@/composables/useReports';
import { useReports } from '@/composables/useReports';

const { loading, fetchViolations, exportCsv } = useReports();

const filters = ref<ReportFilters>({
    start_date: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
    end_date: new Date().toISOString().split('T')[0],
    stack_id: undefined,
    parameter_code: undefined,
});

const violationData = ref<ViolationData | null>(null);

const searchViolations = async () => {
    try {
        violationData.value = await fetchViolations(filters.value);
    } catch (error) {
        console.error('Failed to fetch violations:', error);
    }
};

const exportToCsv = async () => {
    try {
        await exportCsv(filters.value);
    } catch (error) {
        console.error('Failed to export:', error);
    }
};

const getSeverityBadge = (severity: string) => {
    return severity === 'critical' ? 'destructive' : 'secondary';
};
</script>

<template>
    <div class="space-y-6">
        <!-- Filters -->
        <Card>
            <CardHeader>
                <CardTitle class="text-base">Violation Filters</CardTitle>
                <CardDescription>Set date range and filters to search for violations</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="flex gap-4 items-end flex-wrap">
                    <div class="grid gap-2">
                        <Label for="start_date">Start Date</Label>
                        <Input
                            id="start_date"
                            v-model="filters.start_date"
                            type="date"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="end_date">End Date</Label>
                        <Input
                            id="end_date"
                            v-model="filters.end_date"
                            type="date"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="stack">Cerobong</Label>
                        <Select v-model="filters.stack_id">
                            <SelectTrigger id="stack" class="w-[200px]">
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
                            <SelectTrigger id="parameter" class="w-[180px]">
                                <SelectValue placeholder="All Parameters" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="undefined">All Parameters</SelectItem>
                                <SelectItem value="SO2">SO2</SelectItem>
                                <SelectItem value="NOx">NOx</SelectItem>
                                <SelectItem value="O2">O2</SelectItem>
                                <SelectItem value="PM">PM</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <Button @click="searchViolations" :disabled="loading">
                        {{ loading ? 'Searching...' : 'Search' }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Results -->
        <div v-if="violationData">
            <!-- Summary -->
            <div class="grid gap-4 md:grid-cols-4 mb-6">
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm font-medium">Total Violations</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-red-600">{{ violationData.summary.total_violations }}</div>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm font-medium">Period</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-sm">{{ violationData.summary.start_date }} to {{ violationData.summary.end_date }}</div>
                    </CardContent>
                </Card>
            </div>

            <!-- Violations Table -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle class="text-base flex items-center gap-2">
                                <AlertTriangle class="h-5 w-5 text-red-600" />
                                Violations Found
                            </CardTitle>
                            <CardDescription>{{ violationData.summary.total_violations }} violation(s) detected</CardDescription>
                        </div>
                        <Button variant="outline" size="sm" @click="exportToCsv">
                            <FileDown class="mr-2 h-4 w-4" />
                            Export CSV
                        </Button>
                    </div>
                </CardHeader>
                <CardContent>
                    <Table v-if="violationData.violations.length > 0">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Timestamp</TableHead>
                                <TableHead>Cerobong</TableHead>
                                <TableHead>Parameter</TableHead>
                                <TableHead class="text-right">Value</TableHead>
                                <TableHead class="text-right">Threshold</TableHead>
                                <TableHead class="text-right">Deviation</TableHead>
                                <TableHead>Severity</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="(violation, index) in violationData.violations" :key="index">
                                <TableCell>{{ violation.timestamp }}</TableCell>
                                <TableCell>{{ violation.cerobong.name }}</TableCell>
                                <TableCell>{{ violation.parameter.name }}</TableCell>
                                <TableCell class="text-right font-semibold text-red-600">{{ violation.value }} {{ violation.parameter.unit }}</TableCell>
                                <TableCell class="text-right">{{ violation.threshold }}</TableCell>
                                <TableCell class="text-right">+{{ violation.deviation }}</TableCell>
                                <TableCell>
                                    <Badge :variant="getSeverityBadge(violation.severity)">
                                        {{ violation.severity }}
                                    </Badge>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div v-else class="py-12 text-center text-muted-foreground">
                        <AlertTriangle class="h-12 w-12 mx-auto mb-4 text-muted-foreground" />
                        <p>No violations found for the selected criteria</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Empty State -->
        <Card v-if="!loading && !violationData">
            <CardContent class="py-12 text-center">
                <p class="text-muted-foreground">Set filters and search for violations</p>
            </CardContent>
        </Card>
    </div>
</template>
