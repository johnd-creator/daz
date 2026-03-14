<script setup lang="ts">
import { Pencil, Trash2, Power, PowerOff, Upload } from 'lucide-vue-next';
import { ref, onMounted } from 'vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { Textarea } from '@/components/ui/textarea';
import type { Cerobong, CerobongFormData } from '@/composables/useSettings';
import { useSettings } from '@/composables/useSettings';

const { loading, cerobongs, fetchCerobongs, createCerobong, updateCerobong, deleteCerobong, toggleMaintenance, toggleKlhk } = useSettings();

const dialogOpen = ref(false);
const editMode = ref(false);
const selectedCerobong = ref<Cerobong | null>(null);
const formData = ref<CerobongFormData>({
    code: '',
    name: '',
    stack_id: undefined,
    description: '',
    status: 'active',
    maintenance_from: '',
    maintenance_to: '',
    send_to_klhk: false,
});

onMounted(() => {
    fetchCerobongs();
});

const openCreateDialog = () => {
    editMode.value = false;
    selectedCerobong.value = null;
    formData.value = {
        code: '',
        name: '',
        stack_id: undefined,
        description: '',
        status: 'active',
        maintenance_from: '',
        maintenance_to: '',
        send_to_klhk: false,
    };
    dialogOpen.value = true;
};

const openEditDialog = (cerobong: Cerobong) => {
    editMode.value = true;
    selectedCerobong.value = cerobong;
    formData.value = {
        code: cerobong.code,
        name: cerobong.name,
        stack_id: cerobong.stack_id,
        description: cerobong.description || '',
        status: cerobong.status,
        maintenance_from: cerobong.maintenance_from || '',
        maintenance_to: cerobong.maintenance_to || '',
        send_to_klhk: cerobong.send_to_klhk,
    };
    dialogOpen.value = true;
};

const handleSubmit = async () => {
    try {
        if (editMode.value && selectedCerobong.value) {
            await updateCerobong(selectedCerobong.value.id, formData.value);
        } else {
            await createCerobong(formData.value);
        }
        dialogOpen.value = false;
    } catch (error) {
        console.error('Failed to save cerobong:', error);
    }
};

const handleDelete = async (cerobong: Cerobong) => {
    try {
        await deleteCerobong(cerobong.id);
    } catch (error) {
        console.error('Failed to delete cerobong:', error);
    }
};

const handleToggleMaintenance = async (cerobong: Cerobong) => {
    try {
        await toggleMaintenance(cerobong.id);
    } catch (error) {
        console.error('Failed to toggle maintenance:', error);
    }
};

const handleToggleKlhk = async (cerobong: Cerobong) => {
    try {
        await toggleKlhk(cerobong.id, !cerobong.send_to_klhk);
    } catch (error) {
        console.error('Failed to toggle KLHK export:', error);
    }
};

const getStatusBadge = (status: string) => {
    const variants: Record<string, 'default' | 'secondary' | 'destructive'> = {
        active: 'default',
        maintenance: 'secondary',
        broken: 'destructive',
    };
    return variants[status] || 'default';
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex justify-end">
            <Button @click="openCreateDialog">
                Add Cerobong
            </Button>
        </div>

        <div class="rounded-md border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Code</TableHead>
                        <TableHead>Name</TableHead>
                        <TableHead>Stack ID</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>KLHK Export</TableHead>
                        <TableHead>Maintenance</TableHead>
                        <TableHead class="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-if="loading">
                        <TableCell :colspan="7" class="text-center py-8">
                            Loading...
                        </TableCell>
                    </TableRow>
                    <TableRow v-else-if="cerobongs.length === 0">
                        <TableCell :colspan="7" class="text-center py-8">
                            No cerobongs found
                        </TableCell>
                    </TableRow>
                    <TableRow v-for="cerobong in cerobongs" :key="cerobong.id">
                        <TableCell class="font-medium">{{ cerobong.code }}</TableCell>
                        <TableCell>{{ cerobong.name }}</TableCell>
                        <TableCell>{{ cerobong.stack_id }}</TableCell>
                        <TableCell>
                            <Badge :variant="getStatusBadge(cerobong.status)">
                                {{ cerobong.status }}
                            </Badge>
                        </TableCell>
                        <TableCell>
                            <button
                                @click="handleToggleKlhk(cerobong)"
                                class="flex items-center gap-1 text-sm"
                                :class="cerobong.send_to_klhk ? 'text-green-600' : 'text-gray-400'"
                            >
                                <Upload class="h-4 w-4" />
                                {{ cerobong.send_to_klhk ? 'Enabled' : 'Disabled' }}
                            </button>
                        </TableCell>
                        <TableCell>
                            <button
                                @click="handleToggleMaintenance(cerobong)"
                                class="flex items-center gap-1 text-sm"
                                :class="cerobong.is_under_maintenance ? 'text-orange-600' : 'text-gray-400'"
                            >
                                <Power v-if="cerobong.is_under_maintenance" class="h-4 w-4" />
                                <PowerOff v-else class="h-4 w-4" />
                                {{ cerobong.is_under_maintenance ? 'Under Maintenance' : 'Active' }}
                            </button>
                        </TableCell>
                        <TableCell class="text-right">
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="openEditDialog(cerobong)"
                            >
                                <Pencil class="h-4 w-4" />
                            </Button>
                            <AlertDialog>
                                <AlertDialogTrigger as-child>
                                    <Button variant="ghost" size="sm">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </AlertDialogTrigger>
                                <AlertDialogContent>
                                    <AlertDialogHeader>
                                        <AlertDialogTitle>Delete Cerobong?</AlertDialogTitle>
                                        <AlertDialogDescription>
                                            Are you sure you want to delete "{{ cerobong.name }}"? This action cannot be undone.
                                        </AlertDialogDescription>
                                    </AlertDialogHeader>
                                    <AlertDialogFooter>
                                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                                        <AlertDialogAction @click="handleDelete(cerobong)">
                                            Delete
                                        </AlertDialogAction>
                                    </AlertDialogFooter>
                                </AlertDialogContent>
                            </AlertDialog>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <!-- Add/Edit Dialog -->
        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-[500px]">
                <DialogHeader>
                    <DialogTitle>{{ editMode ? 'Edit Cerobong' : 'Add New Cerobong' }}</DialogTitle>
                    <DialogDescription>
                        {{ editMode ? 'Update cerobong configuration' : 'Add a new cerobong to the system' }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-4">
                    <div class="grid gap-2">
                        <Label for="code">Code</Label>
                        <Input
                            id="code"
                            v-model="formData.code"
                            placeholder="CB001"
                            :disabled="editMode"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            v-model="formData.name"
                            placeholder="Cerobong 1"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="stack_id">Stack ID</Label>
                        <Input
                            id="stack_id"
                            v-model.number="formData.stack_id"
                            type="number"
                            placeholder="1"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="description">Description</Label>
                        <Textarea
                            id="description"
                            v-model="formData.description"
                            placeholder="Optional description..."
                            rows="3"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="status">Status</Label>
                        <Select v-model="formData.status">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="active">Active</SelectItem>
                                <SelectItem value="maintenance">Maintenance</SelectItem>
                                <SelectItem value="broken">Broken</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="grid gap-2">
                            <Label for="maintenance_from">Maintenance From</Label>
                            <Input
                                id="maintenance_from"
                                v-model="formData.maintenance_from"
                                type="date"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="maintenance_to">Maintenance To</Label>
                            <Input
                                id="maintenance_to"
                                v-model="formData.maintenance_to"
                                type="date"
                            />
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input
                            id="send_to_klhk"
                            v-model="formData.send_to_klhk"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        <Label for="send_to_klhk" class="cursor-pointer">
                            Send to KLHK
                        </Label>
                    </div>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="dialogOpen = false">
                        Cancel
                    </Button>
                    <Button type="button" @click="handleSubmit" :disabled="loading">
                        {{ loading ? 'Saving...' : editMode ? 'Update' : 'Create' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
