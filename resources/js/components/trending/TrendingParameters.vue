<script setup lang="ts">
import { ref } from 'vue';

interface Parameter {
    code: string;
    name: string;
    unit: string;
    color: string;
}

interface Props {
    availableParameters: Parameter[];
    selectedParameters: string[];
}

interface Emits {
    (e: 'toggle', parameterCode: string): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const isSelected = (code: string) => {
    return props.selectedParameters.includes(code);
};

const handleToggle = (code: string) => {
    emit('toggle', code);
};

const selectAll = () => {
    props.availableParameters.forEach(param => {
        if (!isSelected(param.code)) {
            emit('toggle', param.code);
        }
    });
};

const clearAll = () => {
    props.selectedParameters.forEach(code => {
        emit('toggle', code);
    });
};
</script>

<template>
    <div class="space-y-4 rounded-lg border bg-card p-4">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold">Parameters</h3>
            <div class="flex gap-2">
                <button
                    type="button"
                    class="rounded-md border px-2 py-1 text-xs font-medium transition-colors hover:bg-accent"
                    @click="selectAll"
                >
                    All
                </button>
                <button
                    type="button"
                    class="rounded-md border px-2 py-1 text-xs font-medium transition-colors hover:bg-accent"
                    @click="clearAll"
                >
                    Clear
                </button>
            </div>
        </div>

        <div class="space-y-2">
            <button
                v-for="param in availableParameters"
                :key="param.code"
                type="button"
                :class="[
                    'w-full rounded-md border px-3 py-2 text-left text-sm transition-colors',
                    isSelected(param.code)
                        ? 'border-primary bg-primary/10'
                        : 'border-border hover:bg-accent',
                ]"
                @click="handleToggle(param.code)"
            >
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span
                            class="inline-block h-3 w-3 rounded-full"
                            :style="{ backgroundColor: param.color }"
                        />
                        <div>
                            <div class="font-medium">{{ param.code }}</div>
                            <div class="text-xs text-muted-foreground">{{ param.name }}</div>
                        </div>
                    </div>
                    <div class="text-xs text-muted-foreground">{{ param.unit }}</div>
                </div>
            </button>
        </div>
    </div>
</template>
