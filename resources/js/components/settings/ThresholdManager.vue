<script setup lang="ts">
import { Pencil, RotateCcw } from 'lucide-vue-next';
import { ref, onMounted } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { ParameterThreshold } from '@/composables/useSettings';
import { useSettings } from '@/composables/useSettings';

const { loading, error, validationErrors, parameters, fetchThresholds, updateThreshold } = useSettings();

const editDialogOpen = ref(false);
const selectedParameter = ref<ParameterThreshold | null>(null);
const formData = ref({
    parameter_code: '',
    warning: '',
    critical: '',
    maintenance: '',
});

onMounted(() => {
    fetchThresholds();
});

const openEditDialog = (parameter: ParameterThreshold) => {
    selectedParameter.value = parameter;
    error.value = null;
    validationErrors.value = {};
    formData.value = {
        parameter_code: parameter.parameter_code,
        warning: parameter.thresholds.warning !== null ? String(parameter.thresholds.warning) : '',
        critical: parameter.thresholds.critical !== null ? String(parameter.thresholds.critical) : '',
        maintenance: parameter.thresholds.maintenance !== null ? String(parameter.thresholds.maintenance) : '',
    };
    editDialogOpen.value = true;
};

const parseThreshold = (value: string): number | null => {
    if (value.trim() === '') {
        return null;
    }

    const parsedValue = Number(value);

    return Number.isFinite(parsedValue) ? parsedValue : null;
};

const handleSubmit = async () => {
    if (!selectedParameter.value) return;

    try {
        await updateThreshold(selectedParameter.value.parameter_code, {
            warning: parseThreshold(formData.value.warning),
            critical: parseThreshold(formData.value.critical),
            maintenance: parseThreshold(formData.value.maintenance),
        });
        editDialogOpen.value = false;
    } catch (error) {
        console.error('Failed to update threshold:', error);
    }
};

const getSeverityBadge = (value: number | null, type: 'warning' | 'critical' | 'maintenance') => {
    if (value === null) return 'default';

    if (type === 'warning') return 'secondary';
    if (type === 'critical') return 'destructive';
    return 'default';
};
</script>

<template>
    <div class="space-y-4">
        <div v-if="error" class="rounded-md border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-300">
            {{ error }}
        </div>

        <div class="flex justify-end">
            <Button variant="outline" @click="fetchThresholds">
                <RotateCcw class="mr-2 h-4 w-4" />
                Refresh
            </Button>
        </div>

        <div class="rounded-md border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Parameter</TableHead>
                        <TableHead>Unit</TableHead>
                        <TableHead class="text-right">Warning</TableHead>
                        <TableHead class="text-right">Critical</TableHead>
                        <TableHead class="text-right">Maintenance</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="loading">
                        <TableCell :colspan="6" class="text-center py-8">
                            Loading...
                        </TableCell>
                    </TableRow>
                    <TableRow v-else-if="parameters.length === 0">
                        <TableCell :colspan="6" class="text-center py-8">
                            No parameters found
                        </TableCell>
                    </TableRow>
                    <TableRow v-for="parameter in parameters" :key="parameter.id">
                        <TableCell class="font-medium">
                            <div>
                                <div class="text-sm font-semibold">{{ parameter.parameter_name }}</div>
                                <div class="text-xs text-muted-foreground">{{ parameter.parameter_code }}</div>
                            </div>
                        </TableCell>
                        <TableCell>{{ parameter.unit }}</TableCell>
                        <TableCell class="text-right">
                            <Badge v-if="parameter.thresholds.warning !== null" :variant="getSeverityBadge(parameter.thresholds.warning, 'warning')">
                                {{ parameter.thresholds.warning }}
                            </Badge>
                            <span v-else class="text-muted-foreground text-sm">Not set</span>
                        </TableCell>
                        <TableCell class="text-right">
                            <Badge v-if="parameter.thresholds.critical !== null" :variant="getSeverityBadge(parameter.thresholds.critical, 'critical')">
                                {{ parameter.thresholds.critical }}
                            </Badge>
                            <span v-else class="text-muted-foreground text-sm">Not set</span>
                        </TableCell>
                        <TableCell class="text-right">
                            <Badge v-if="parameter.thresholds.maintenance !== null" :variant="getSeverityBadge(parameter.thresholds.maintenance, 'maintenance')">
                                {{ parameter.thresholds.maintenance }}
                            </Badge>
                            <span v-else class="text-muted-foreground text-sm">Not set</span>
                        </TableCell>
                        <TableCell class="text-right">
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="openEditDialog(parameter)"
                            >
                                <Pencil class="h-4 w-4" />
                            </Button>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <!-- Edit Threshold Dialog -->
        <Dialog v-model:open="editDialogOpen">
            <DialogContent class="sm:max-w-[400px]">
                <DialogHeader>
                    <DialogTitle>Edit Thresholds</DialogTitle>
                    <DialogDescription v-if="selectedParameter">
                        Configure thresholds for {{ selectedParameter.parameter_name }}
                        ({{ selectedParameter.parameter_code }})
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-4">
                    <div class="grid gap-2">
                        <Label for="warning">Warning Threshold</Label>
                        <Input
                            id="warning"
                            v-model="formData.warning"
                            type="number"
                            step="0.01"
                            placeholder="Set warning threshold"
                        />
                        <p class="text-xs text-muted-foreground">
                            Value above this level will trigger a warning alert
                        </p>
                        <p v-if="validationErrors.warning?.[0]" class="text-xs text-red-600 dark:text-red-400">
                            {{ validationErrors.warning[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="critical">Critical Threshold</Label>
                        <Input
                            id="critical"
                            v-model="formData.critical"
                            type="number"
                            step="0.01"
                            placeholder="Set critical threshold"
                        />
                        <p class="text-xs text-muted-foreground">
                            Value above this level will trigger a critical alert
                        </p>
                        <p v-if="validationErrors.critical?.[0]" class="text-xs text-red-600 dark:text-red-400">
                            {{ validationErrors.critical[0] }}
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="maintenance">Maintenance Threshold</Label>
                        <Input
                            id="maintenance"
                            v-model="formData.maintenance"
                            type="number"
                            step="0.01"
                            placeholder="Set maintenance threshold"
                        />
                        <p class="text-xs text-muted-foreground">
                            Value above this level indicates maintenance is needed
                        </p>
                        <p v-if="validationErrors.maintenance?.[0]" class="text-xs text-red-600 dark:text-red-400">
                            {{ validationErrors.maintenance[0] }}
                        </p>
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="editDialogOpen = false">
                        Cancel
                    </Button>
                    <Button type="button" @click="handleSubmit" :disabled="loading">
                        {{ loading ? 'Saving...' : 'Save' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
