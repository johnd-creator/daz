<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useSettings } from '@/composables/useSettings';
import type { ParameterThreshold, ThresholdData } from '@/composables/useSettings';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pencil, RotateCcw } from 'lucide-vue-next';

const { loading, parameters, fetchThresholds, updateThreshold, batchUpdateThresholds } = useSettings();

const editDialogOpen = ref(false);
const selectedParameter = ref<ParameterThreshold | null>(null);
const formData = ref<ThresholdData>({
    parameter_code: '',
    warning: undefined,
    critical: undefined,
    maintenance: undefined,
});

onMounted(() => {
    fetchThresholds();
});

const openEditDialog = (parameter: ParameterThreshold) => {
    selectedParameter.value = parameter;
    formData.value = {
        parameter_code: parameter.parameter_code,
        warning: parameter.thresholds.warning || undefined,
        critical: parameter.thresholds.critical || undefined,
        maintenance: parameter.thresholds.maintenance || undefined,
    };
    editDialogOpen.value = true;
};

const handleSubmit = async () => {
    if (!selectedParameter.value) return;

    try {
        await updateThreshold(selectedParameter.value.parameter_code, formData.value);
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
                            v-model.number="formData.warning"
                            type="number"
                            step="0.01"
                            placeholder="Set warning threshold"
                        />
                        <p class="text-xs text-muted-foreground">
                            Value above this level will trigger a warning alert
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="critical">Critical Threshold</Label>
                        <Input
                            id="critical"
                            v-model.number="formData.critical"
                            type="number"
                            step="0.01"
                            placeholder="Set critical threshold"
                        />
                        <p class="text-xs text-muted-foreground">
                            Value above this level will trigger a critical alert
                        </p>
                    </div>
                    <div class="grid gap-2">
                        <Label for="maintenance">Maintenance Threshold</Label>
                        <Input
                            id="maintenance"
                            v-model.number="formData.maintenance"
                            type="number"
                            step="0.01"
                            placeholder="Set maintenance threshold"
                        />
                        <p class="text-xs text-muted-foreground">
                            Value above this level indicates maintenance is needed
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
