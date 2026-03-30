<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref } from 'vue';
import FormulaEditor from '@/components/parameters/FormulaEditor.vue';
import FormulaHistoryList from '@/components/parameters/FormulaHistoryList.vue';
import FormulaSandbox from '@/components/parameters/FormulaSandbox.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface Parameter {
    id: number;
    code: string;
    name: string;
    threshold: number;
    unit: string;
    normalize: string | null;
    correction: boolean;
    adjust: string | null;
    constant: number | null;
    formula: string | null;
    color: string | null;
    modbus_address: string | null;
    modbus_datatype: string | null;
    modbus_register_type: string | null;
    cerobong: {
        code: string;
        name: string;
        stack_id?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Home',
        href: '/',
    },
    {
        title: 'Configuration',
        href: '/parameters',
    },
    {
        title: 'Parameters',
        href: '/parameters',
    },
];

const parameters = ref<Parameter[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);

const fetchParameters = async () => {
    loading.value = true;
    error.value = null;
    try {
        const response = await axios.get('/api/v1/parameters');
        parameters.value = response.data.data;
    } catch (err) {
        error.value = 'Failed to fetch parameters';
        console.error(err);
    } finally {
        loading.value = false;
    }
};

const editingParameter = ref<Parameter | null>(null);
const isDialogOpen = ref(false);
const saving = ref(false);
const activeTab = ref('configuration');
const validationErrors = ref<{
    normalize?: string[];
    adjust?: string[];
    formula?: string[];
}>({});
const saveError = ref<string | null>(null);
const saveFieldErrors = ref<Record<string, string[]>>({});

const openEditDialog = (param: Parameter) => {
    editingParameter.value = JSON.parse(JSON.stringify(param)); // Deep copy
    isDialogOpen.value = true;
    activeTab.value = 'configuration';
    validationErrors.value = {};
    saveError.value = null;
    saveFieldErrors.value = {};
};

const toNullableString = (value: string | null) => {
    if (value === null) {
        return null;
    }

    const trimmedValue = value.trim();

    return trimmedValue === '' ? null : trimmedValue;
};

const toNullableNumber = (value: number | string | null) => {
    if (value === null || value === '') {
        return null;
    }

    return Number(value);
};

const saveParameter = async () => {
    if (!editingParameter.value) return;

    // Validate sebelum save
    const hasErrors = Object.values(validationErrors.value).some(errors => errors && errors.length > 0);
    if (hasErrors) {
        alert('Please fix validation errors before saving.');
        activeTab.value = 'configuration';
        return;
    }

    saving.value = true;
    saveError.value = null;
    saveFieldErrors.value = {};
    try {
        await axios.patch(`/api/v1/parameters/${editingParameter.value.id}/formula`, {
            normalize: toNullableString(editingParameter.value.normalize),
            adjust: toNullableString(editingParameter.value.adjust),
            constant: toNullableNumber(editingParameter.value.constant),
            correction: editingParameter.value.correction,
            formula: toNullableString(editingParameter.value.formula),
            color: editingParameter.value.color,
            modbus_address: toNullableString(editingParameter.value.modbus_address),
            modbus_datatype: toNullableString(editingParameter.value.modbus_datatype),
            modbus_register_type: toNullableString(editingParameter.value.modbus_register_type),
        });
        await fetchParameters();
        isDialogOpen.value = false;
    } catch (err: any) {
        console.error('Failed to update parameter', err);
        saveFieldErrors.value = err.response?.data?.errors ?? {};
        saveError.value = Object.values(saveFieldErrors.value).flat()[0] || err.response?.data?.message || 'Failed to save parameter. Please try again.';
        activeTab.value = 'configuration';
    } finally {
        saving.value = false;
    }
};

const handleValidation = (formulaType: string, result: any) => {
    if (!result.valid) {
        validationErrors.value[formulaType as keyof typeof validationErrors] = result.errors;
    } else {
        validationErrors.value[formulaType as keyof typeof validationErrors] = [];
    }
};

const handleRollbackSuccess = async () => {
    await fetchParameters();
    // Refresh editing parameter data
    if (editingParameter.value) {
        const updated = parameters.value.find(p => p.id === editingParameter.value!.id);
        if (updated) {
            editingParameter.value = JSON.parse(JSON.stringify(updated));
        }
    }
};

onMounted(() => {
    fetchParameters();

    // Handle quick action query params
    const urlParams = new URLSearchParams(window.location.search);
    const action = urlParams.get('action');

    // Wait for parameters to load before handling actions
    setTimeout(() => {
        if (action === 'edit' && parameters.value.length > 0) {
            // Auto-open first parameter edit dialog
            openEditDialog(parameters.value[0]);
        } else if (action === 'test' && parameters.value.length > 0) {
            // Auto-open first parameter in test mode
            openEditDialog(parameters.value[0]);
            activeTab.value = 'testing';
        } else if (action === 'history' && parameters.value.length > 0) {
            // Auto-open first parameter in history mode
            openEditDialog(parameters.value[0]);
            activeTab.value = 'history';
        }
    }, 500);
});
</script>

<template>
    <Head title="Parameter Configuration - DAZ" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Parameter Configuration</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Manage parameter formulas and corrections for data processing.
                    </p>
                </div>
                <Button @click="fetchParameters" variant="outline" size="sm">
                    Refresh
                </Button>
            </div>

            <div v-if="error" class="rounded-lg border border-red-500/50 bg-red-500/10 p-4 text-red-700 dark:text-red-400">
                {{ error }}
            </div>

            <div v-if="loading" class="flex justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
            </div>

            <div v-else class="rounded-md border">
                <table class="w-full text-sm text-left">
                    <thead class="bg-muted/50 text-muted-foreground font-medium border-b">
                        <tr>
                            <th class="p-4">Code</th>
                            <th class="p-4">Name</th>
                            <th class="p-4">Cerobong</th>
                            <th class="p-4">Threshold</th>
                            <th class="p-4">Collector</th>
                            <th class="p-4">Normalize</th>
                            <th class="p-4">Adjust</th>
                            <th class="p-4">Constant</th>
                            <th class="p-4">Correction</th>
                            <th class="p-4">Formula Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="param in parameters" :key="param.id" class="hover:bg-muted/50 transition-colors">
                            <td class="p-4 font-medium">{{ param.code }}</td>
                            <td class="p-4">{{ param.name }}</td>
                            <td class="p-4">{{ param.cerobong?.code }}</td>
                            <td class="p-4">{{ param.threshold }} {{ param.unit }}</td>
                            <td class="p-4 text-xs text-muted-foreground">
                                <div>{{ param.modbus_address || '-' }}</div>
                                <div>{{ param.modbus_datatype || '-' }} / {{ param.modbus_register_type || '-' }}</div>
                            </td>
                            <td class="p-4 font-mono text-xs">{{ param.normalize || '-' }}</td>
                            <td class="p-4 font-mono text-xs">{{ param.adjust || '-' }}</td>
                            <td class="p-4">{{ param.constant || '-' }}</td>
                            <td class="p-4">
                                <span :class="param.correction ? 'text-green-600 bg-green-100 px-2 py-1 rounded text-xs' : 'text-gray-500 bg-gray-100 px-2 py-1 rounded text-xs'">
                                    {{ param.correction ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex items-center space-x-1">
                                    <span v-if="param.normalize || param.adjust || param.formula" class="inline-flex items-center px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">
                                        Configured
                                    </span>
                                    <span v-else class="inline-flex items-center px-2 py-1 bg-gray-100 text-gray-600 rounded text-xs">
                                        None
                                    </span>
                                </div>
                            </td>
                            <td class="p-4 text-right">
                                <Button variant="outline" size="sm" @click="openEditDialog(param)">
                                    Edit Formulas
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Enhanced Edit Dialog with Tabs -->
        <Dialog :open="isDialogOpen" @update:open="isDialogOpen = $event">
            <DialogContent class="sm:max-w-[800px] max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Edit Parameter: {{ editingParameter?.code }}</DialogTitle>
                    <DialogDescription>
                        Configure formulas, test with sample values, and view change history.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="editingParameter" class="py-4">
                    <Tabs v-model="activeTab" class="w-full">
                        <TabsList class="grid w-full grid-cols-3">
                            <TabsTrigger value="configuration">Formula Configuration</TabsTrigger>
                            <TabsTrigger value="testing">Test & Preview</TabsTrigger>
                            <TabsTrigger value="history">Change History</TabsTrigger>
                        </TabsList>

                        <!-- Tab 1: Formula Configuration -->
                        <TabsContent value="configuration" class="space-y-4 mt-4">
                            <div class="space-y-4">
                                <div v-if="saveError" class="rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                                    {{ saveError }}
                                </div>

                                <div class="rounded-lg border p-4 space-y-4">
                                    <div>
                                        <h3 class="text-sm font-semibold">Collector Modbus Configuration</h3>
                                        <p class="text-xs text-muted-foreground mt-1">
                                            Source of truth untuk collector Docker. Perubahan config collector akan mengikuti metadata ini saat startup.
                                        </p>
                                    </div>

                                    <div class="grid grid-cols-4 items-center gap-4">
                                        <Label for="modbus_address" class="text-right">Modbus Address</Label>
                                        <Input
                                            id="modbus_address"
                                            v-model="editingParameter.modbus_address"
                                            class="col-span-3"
                                            placeholder="3150"
                                        />
                                    </div>
                                    <p v-if="saveFieldErrors.modbus_address?.[0]" class="text-sm text-red-600 dark:text-red-400">
                                        {{ saveFieldErrors.modbus_address[0] }}
                                    </p>

                                    <div class="grid grid-cols-4 items-center gap-4">
                                        <Label for="modbus_datatype" class="text-right">Data Type</Label>
                                        <select
                                            id="modbus_datatype"
                                            v-model="editingParameter.modbus_datatype"
                                            class="col-span-3 flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                        >
                                            <option value="">Select data type</option>
                                            <option value="float32">float32</option>
                                            <option value="unsign">unsign</option>
                                        </select>
                                    </div>
                                    <p v-if="saveFieldErrors.modbus_datatype?.[0]" class="text-sm text-red-600 dark:text-red-400">
                                        {{ saveFieldErrors.modbus_datatype[0] }}
                                    </p>

                                    <div class="grid grid-cols-4 items-center gap-4">
                                        <Label for="modbus_register_type" class="text-right">Register Type</Label>
                                        <select
                                            id="modbus_register_type"
                                            v-model="editingParameter.modbus_register_type"
                                            class="col-span-3 flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                        >
                                            <option value="">Select register type</option>
                                            <option value="holding">holding</option>
                                            <option value="input">input</option>
                                        </select>
                                    </div>
                                    <p v-if="saveFieldErrors.modbus_register_type?.[0]" class="text-sm text-red-600 dark:text-red-400">
                                        {{ saveFieldErrors.modbus_register_type[0] }}
                                    </p>
                                </div>

                                <!-- Normalize Formula -->
                                <FormulaEditor
                                    v-model="editingParameter.normalize"
                                    label="Normalize Formula"
                                    formula-type="normalize"
                                    :parameter-id="editingParameter.id"
                                    placeholder="Enter normalization formula (e.g., $value * 0.95)"
                                    @validate="(result) => handleValidation('normalize', result)"
                                />

                                <!-- Adjust Formula -->
                                <FormulaEditor
                                    v-model="editingParameter.adjust"
                                    label="Adjust Formula"
                                    formula-type="adjust"
                                    :parameter-id="editingParameter.id"
                                    placeholder="Enter adjustment formula (e.g., $value + 10)"
                                    @validate="(result) => handleValidation('adjust', result)"
                                />

                                <!-- Constant Offset -->
                                <div class="grid grid-cols-4 items-center gap-4">
                                    <Label for="constant" class="text-right">Constant Offset</Label>
                                    <Input
                                        id="constant"
                                        type="number"
                                        step="0.01"
                                        v-model="editingParameter.constant"
                                        class="col-span-3"
                                        placeholder="0.00"
                                    />
                                </div>
                                <p v-if="saveFieldErrors.constant?.[0]" class="text-sm text-red-600 dark:text-red-400">
                                    {{ saveFieldErrors.constant[0] }}
                                </p>

                                <!-- Main Formula -->
                                <FormulaEditor
                                    v-model="editingParameter.formula"
                                    label="Main/Correction Formula"
                                    formula-type="correction"
                                    :parameter-id="editingParameter.id"
                                    placeholder="Enter correction formula (e.g., $value * (21 / (21 - $O2)))"
                                    @validate="(result) => handleValidation('formula', result)"
                                />

                                <!-- Enable Correction Checkbox -->
                                <div class="grid grid-cols-4 items-center gap-4">
                                    <Label for="correction" class="text-right">Enable Correction</Label>
                                    <div class="flex items-center space-x-2 col-span-3">
                                        <Checkbox
                                            id="correction"
                                            :checked="editingParameter.correction"
                                            @update:checked="(checked) => editingParameter!.correction = checked"
                                        />
                                        <label for="correction" class="text-sm font-medium leading-none">
                                            Apply main correction formula
                                        </label>
                                    </div>
                                </div>
                                <p v-if="saveFieldErrors.correction?.[0]" class="text-sm text-red-600 dark:text-red-400">
                                    {{ saveFieldErrors.correction[0] }}
                                </p>

                                <!-- Color Picker -->
                                <div class="grid grid-cols-4 items-center gap-4">
                                    <Label for="color" class="text-right">Display Color</Label>
                                    <Input
                                        id="color"
                                        type="color"
                                        v-model="editingParameter.color"
                                        class="col-span-3 h-10 p-1"
                                    />
                                </div>
                                <p v-if="saveFieldErrors.color?.[0]" class="text-sm text-red-600 dark:text-red-400">
                                    {{ saveFieldErrors.color[0] }}
                                </p>
                            </div>

                            <!-- Validation Summary -->
                            <div v-if="Object.keys(validationErrors).length > 0" class="rounded-lg border p-4 mt-4" :class="Object.values(validationErrors).some(e => e && e.length > 0) ? 'border-red-200 bg-red-50' : 'border-green-200 bg-green-50'">
                                <p class="text-sm font-medium" :class="Object.values(validationErrors).some(e => e && e.length > 0) ? 'text-red-800' : 'text-green-800'">
                                    {{ Object.values(validationErrors).some(e => e && e.length > 0) ? 'Please fix validation errors before saving' : 'All formulas are valid' }}
                                </p>
                            </div>
                        </TabsContent>

                        <!-- Tab 2: Test & Preview -->
                        <TabsContent value="testing" class="mt-4">
                            <FormulaSandbox
                                :parameter-id="editingParameter.id"
                                :formulas="{
                                    normalize: editingParameter.normalize,
                                    adjust: editingParameter.adjust,
                                    constant: editingParameter.constant,
                                    correction: editingParameter.correction,
                                    formula: editingParameter.formula,
                                }"
                            />
                        </TabsContent>

                        <!-- Tab 3: Change History -->
                        <TabsContent value="history" class="mt-4">
                            <FormulaHistoryList
                                :parameter-id="editingParameter.id"
                                @rollback-success="handleRollbackSuccess"
                            />
                        </TabsContent>
                    </Tabs>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="isDialogOpen = false">Cancel</Button>
                    <Button type="submit" @click="saveParameter" :disabled="saving">
                        {{ saving ? 'Saving...' : 'Save Changes' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Info Section -->
        <div class="px-6 pb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-lg border p-4">
                <h3 class="font-semibold text-sm mb-2">Formula Pipeline</h3>
                <p class="text-xs text-muted-foreground">
                    Formulas are applied in sequence: Normalize → Adjust → Constant → Correction.
                    Each step transforms the sensor value before the next step.
                </p>
            </div>
            <div class="rounded-lg border p-4">
                <h3 class="font-semibold text-sm mb-2">Available Variables</h3>
                <p class="text-xs text-muted-foreground">
                    <code class="bg-muted px-1 rounded">$value</code> - Current sensor value<br>
                    <code class="bg-muted px-1 rounded">$O2</code> - Oxygen level<br>
                    <code class="bg-muted px-1 rounded">$threshold</code> - Parameter threshold<br>
                    <code class="bg-muted px-1 rounded">$constant</code> - Constant offset
                </p>
            </div>
            <div class="rounded-lg border p-4">
                <h3 class="font-semibold text-sm mb-2">Available Functions</h3>
                <p class="text-xs text-muted-foreground">
                    abs(), min(), max(), round(), ceil(), floor(), sqrt(), pow(), log(), sin(), cos()...
                </p>
            </div>
        </div>
    </AppLayout>
</template>
