<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useReports } from '@/composables/useReports';
import type { DailyReportData } from '@/composables/useReports';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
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
import { Calendar, FileDown, AlertTriangle } from 'lucide-vue-next';

const { loading, fetchDailyReport } = useReports();

const selectedDate = ref(new Date().toISOString().split('T')[0]);
const selectedStackId = ref<number | undefined>(undefined);
const reportData = ref<DailyReportData | null>(null);

const generateReport = async () => {
    try {
        reportData.value = await fetchDailyReport(selectedDate.value, selectedStackId.value);
    } catch (error) {
        console.error('Failed to generate report:', error);
    }
};

onMounted(() => {
    generateReport();
});
</script>

<template>
    <div class="space-y-6">
        <!-- Filters -->
        <Card>
            <CardHeader>
                <CardTitle class="text-base">Report Filters</CardTitle>
                <CardDescription>Select date and cerobong for the report</CardDescription>
            </CardHeader>
            <CardContent>
                <div class="flex gap-4 items-end">
                    <div class="grid gap-2">
                        <Label for="date">Date</Label>
                        <div class="relative">
                            <Calendar class="absolute left-3 top-3 h-4 w-4 text-muted-foreground" />
                            <Input
                                id="date"
                                v-model="selectedDate"
                                type="date"
                                class="pl-9"
                            />
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <Label for="stack">Cerobong</Label>
                        <Select v-model="selectedStackId">
                            <SelectTrigger id="stack" class="w-[200px]">
                                <SelectValue placeholder="All Cerobongs" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem :value="undefined">All Cerobongs</SelectItem>
                                <!-- TODO: Load cerobongs from API -->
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
        <div v-if="reportData" class="grid gap-4 md:grid-cols-4">
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Total Readings</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ reportData.summary.total_readings }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Compliant</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-green-600">{{ reportData.summary.compliant_readings }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Violations</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-red-600">{{ reportData.summary.violation_count }}</div>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-sm font-medium">Compliance Rate</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold" :class="reportData.summary.compliance_percentage >= 95 ? 'text-green-600' : 'text-orange-600'">
                        {{ reportData.summary.compliance_percentage }}%
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Violations List -->
        <Card v-if="reportData && reportData.violations.length > 0">
            <CardHeader>
                <CardTitle class="text-base flex items-center gap-2">
                    <AlertTriangle class="h-5 w-5 text-red-600" />
                    Violations Detected
                </CardTitle>
                <CardDescription>{{ reportData.violations.length }} violation(s) found</CardDescription>
            </CardHeader>
            <CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Timestamp</TableHead>
                            <TableHead>Cerobong</TableHead>
                            <TableHead>Parameter</TableHead>
                            <TableHead class="text-right">Value</TableHead>
                            <TableHead class="text-right">Threshold</TableHead>
                            <TableHead class="text-right">Deviation</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="(violation, index) in reportData.violations" :key="index">
                            <TableCell>{{ violation.timestamp }}</TableCell>
                            <TableCell>{{ violation.cerobong }}</TableCell>
                            <TableCell>{{ violation.parameter }}</TableCell>
                            <TableCell class="text-right font-semibold text-red-600">{{ violation.value }}</TableCell>
                            <TableCell class="text-right">{{ violation.threshold }}</TableCell>
                            <TableCell class="text-right">+{{ violation.deviation }}</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Detailed Data -->
        <div v-if="reportData" class="space-y-4">
            <div v-for="(cerobongData, index) in reportData.data" :key="index">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">{{ cerobongData.cerobong.name }}</CardTitle>
                        <CardDescription>Stack ID: {{ cerobongData.cerobong.stack_id }}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Parameter</TableHead>
                                    <TableHead>Unit</TableHead>
                                    <TableHead class="text-right">Average</TableHead>
                                    <TableHead class="text-right">Min</TableHead>
                                    <TableHead class="text-right">Max</TableHead>
                                    <TableHead class="text-right">Count</TableHead>
                                    <TableHead>Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="(param, pIndex) in cerobongData.parameters" :key="pIndex">
                                    <TableCell>{{ param.parameter_name }}</TableCell>
                                    <TableCell>{{ param.unit }}</TableCell>
                                    <TableCell class="text-right">{{ param.average }}</TableCell>
                                    <TableCell class="text-right">{{ param.min }}</TableCell>
                                    <TableCell class="text-right">{{ param.max }}</TableCell>
                                    <TableCell class="text-right">{{ param.count }}</TableCell>
                                    <TableCell>
                                        <Badge :variant="param.has_violation ? 'destructive' : 'default'">
                                            {{ param.compliance_status }}
                                        </Badge>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Empty State -->
        <Card v-if="!loading && !reportData">
            <CardContent class="py-12 text-center">
                <p class="text-muted-foreground">Generate a report to see data</p>
            </CardContent>
        </Card>
    </div>
</template>
