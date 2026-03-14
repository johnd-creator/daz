<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { AlertCircle } from 'lucide-vue-next';

interface AlertItem {
    cerobong: string;
    message: string;
    type: 'maintenance' | 'warning' | 'error';
}

interface Props {
    alerts: AlertItem[];
}

const props = defineProps<Props>();

const hasAlerts = computed(() => props.alerts.length > 0);

const alertIcon = computed(() => {
    return AlertCircle;
});

const alertClass = computed(() => (alert: AlertItem) => {
    const classes = {
        maintenance: 'border-yellow-500/50 bg-yellow-500/10',
        warning: 'border-orange-500/50 bg-orange-500/10',
        error: 'border-red-500/50 bg-red-500/10',
    };

    return classes[alert.type];
});

const badgeClass = computed(() => (alert: AlertItem) => {
    const classes = {
        maintenance: 'bg-yellow-500/20 text-yellow-700 dark:text-yellow-400',
        warning: 'bg-orange-500/20 text-orange-700 dark:text-orange-400',
        error: 'bg-red-500/20 text-red-700 dark:text-red-400',
    };

    return classes[alert.type];
});
</script>

<template>
    <Card v-if="hasAlerts" class="border-yellow-500/20">
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                <AlertCircle class="h-5 w-5 text-yellow-600" />
                Active Alerts ({{ alerts.length }})
            </CardTitle>
        </CardHeader>
        <CardContent>
            <div class="space-y-3">
                <Alert v-for="alert in alerts" :key="alert.cerobong" :class="alertClass(alert)">
                    <AlertCircle class="h-4 w-4" />
                    <AlertTitle class="flex items-center justify-between">
                        <span>{{ alert.cerobong }}</span>
                        <Badge :class="badgeClass(alert)">
                            {{ alert.type.toUpperCase() }}
                        </Badge>
                    </AlertTitle>
                    <AlertDescription class="mt-2">
                        {{ alert.message }}
                    </AlertDescription>
                </Alert>
            </div>
        </CardContent>
    </Card>
</template>