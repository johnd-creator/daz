<script setup lang="ts">
import { ref } from 'vue';

interface DateRange {
    from: string;
    to: string;
}

interface Props {
    stackId: string;
    resolution: 'raw' | '5min' | '1hour' | '1day';
    dateRange: DateRange;
    loading?: boolean;
}

interface Emits {
    (e: 'dateRangeChange', value: DateRange): void;
    (e: 'resolutionChange', value: 'raw' | '5min' | '1hour' | '1day'): void;
    (e: 'apply'): void;
    (e: 'refresh'): void;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const emit = defineEmits<Emits>();

const localDateRange = ref({
    from: props.dateRange.from,
    to: props.dateRange.to,
});

const localResolution = ref(props.resolution);

const resolutionOptions = [
    { value: 'raw', label: 'Raw Data' },
    { value: '5min', label: '5 Minutes' },
    { value: '1hour', label: '1 Hour' },
    { value: '1day', label: '1 Day' },
];

const quickRanges = [
    {
        label: 'Last 24 Hours',
        from: () => new Date(Date.now() - 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
        to: () => new Date().toISOString().slice(0, 10),
    },
    {
        label: 'Last 7 Days',
        from: () => new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
        to: () => new Date().toISOString().slice(0, 10),
    },
    {
        label: 'Last 30 Days',
        from: () => new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
        to: () => new Date().toISOString().slice(0, 10),
    },
    {
        label: 'Last 90 Days',
        from: () => new Date(Date.now() - 90 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
        to: () => new Date().toISOString().slice(0, 10),
    },
];

const handleQuickRange = (range: { from: () => string; to: () => string }) => {
    localDateRange.value = {
        from: range.from(),
        to: range.to(),
    };
    emit('dateRangeChange', localDateRange.value);
    emit('apply');
};

const handleApply = () => {
    emit('dateRangeChange', localDateRange.value);
    emit('resolutionChange', localResolution.value);
    emit('apply');
};

const handleRefresh = () => {
    emit('refresh');
};

const formatDate = (dateString: string): string => {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
};
</script>

<template>
    <div class="space-y-4 rounded-lg border bg-card p-4">
        <div>
            <h3 class="mb-4 text-lg font-semibold">Filters</h3>

            <div class="space-y-4">
                <div>
                    <label class="mb-2 block text-sm font-medium">Stack ID</label>
                    <input
                        type="text"
                        :value="stackId"
                        disabled
                        class="w-full rounded-md border bg-muted px-3 py-2 text-sm"
                    />
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Resolution</label>
                    <select
                        v-model="localResolution"
                        class="w-full rounded-md border px-3 py-2 text-sm"
                    >
                        <option
                            v-for="option in resolutionOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">Date Range</label>
                    <div class="space-y-2">
                        <input
                            v-model="localDateRange.from"
                            type="date"
                            class="w-full rounded-md border px-3 py-2 text-sm"
                        />
                        <input
                            v-model="localDateRange.to"
                            type="date"
                            class="w-full rounded-md border px-3 py-2 text-sm"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="quick in quickRanges"
                        :key="quick.label"
                        type="button"
                        class="rounded-md border px-3 py-1.5 text-xs font-medium transition-colors hover:bg-accent"
                        @click="handleQuickRange(quick)"
                    >
                        {{ quick.label }}
                    </button>
                </div>

                <div class="flex gap-2">
                    <button
                        type="button"
                        :disabled="loading"
                        class="flex-1 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="handleApply"
                    >
                        Apply
                    </button>
                    <button
                        type="button"
                        :disabled="loading"
                        class="rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-accent disabled:cursor-not-allowed disabled:opacity-50"
                        @click="handleRefresh"
                    >
                        <span v-if="loading" class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-solid border-current border-r-transparent align-[-0.125em]" />
                        <span v-else>🔄</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
