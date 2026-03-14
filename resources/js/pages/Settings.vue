<script setup lang="ts">
import { User, Lock, ShieldCheck, Palette, Flame, SlidersHorizontal } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';
import AppearanceSettings from '@/components/settings/AppearanceSettings.vue';
import CerobongManager from '@/components/settings/CerobongManager.vue';
import PasswordSettings from '@/components/settings/PasswordSettings.vue';
import ProfileSettings from '@/components/settings/ProfileSettings.vue';
import ThresholdManager from '@/components/settings/ThresholdManager.vue';
import TwoFactorSettings from '@/components/settings/TwoFactorSettings.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Heading } from '@/components/ui/heading';
import AppLayout from '@/layouts/AppLayout.vue';

const activeTab = ref('profile');

const navItems = [
    {
        value: 'profile',
        label: 'Profile',
        description: 'Manage your personal information',
        icon: User,
    },
    {
        value: 'password',
        label: 'Password',
        description: 'Change your account password',
        icon: Lock,
    },
    {
        value: 'two-factor',
        label: 'Two-factor',
        description: 'Add an extra layer of security',
        icon: ShieldCheck,
    },
    {
        value: 'appearance',
        label: 'Appearance',
        description: 'Customize the look and feel',
        icon: Palette,
    },
    {
        value: 'cerobong',
        label: 'Cerobong',
        description: 'Manage chimney configurations',
        icon: Flame,
    },
    {
        value: 'threshold',
        label: 'Threshold',
        description: 'Configure alert thresholds',
        icon: SlidersHorizontal,
    },
];

const activeItem = () => navItems.find((item) => item.value === activeTab.value);

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    if (tabParam) {
        activeTab.value = tabParam;
    }
});

watch(activeTab, (newTab) => {
    const url = new URL(window.location.href);
    if (newTab === 'profile') {
        url.searchParams.delete('tab');
    } else {
        url.searchParams.set('tab', newTab);
    }
    window.history.replaceState({}, '', url.toString());
});

const breadcrumbs = [{ title: 'Settings', href: '/settings' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-6">
            <Heading title="Settings" description="Manage your account and system settings" />

            <div class="flex flex-col gap-6 lg:flex-row lg:gap-8">
                <!-- Sidebar Navigation -->
                <aside class="w-full shrink-0 lg:w-52">
                    <nav class="flex gap-1 overflow-x-auto lg:flex-col">
                        <button
                            v-for="item in navItems"
                            :key="item.value"
                            @click="activeTab = item.value"
                            :class="[
                                'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors whitespace-nowrap text-left w-full',
                                activeTab === item.value
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                            ]"
                        >
                            <component :is="item.icon" class="size-4 shrink-0" />
                            {{ item.label }}
                        </button>
                    </nav>
                </aside>

                <!-- Content Card -->
                <div class="min-w-0 flex-1">
                    <Card>
                        <CardHeader>
                            <CardTitle>{{ activeItem()?.label }}</CardTitle>
                            <CardDescription>{{ activeItem()?.description }}</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ProfileSettings v-if="activeTab === 'profile'" />
                            <PasswordSettings v-else-if="activeTab === 'password'" />
                            <TwoFactorSettings v-else-if="activeTab === 'two-factor'" />
                            <AppearanceSettings v-else-if="activeTab === 'appearance'" />
                            <CerobongManager v-else-if="activeTab === 'cerobong'" />
                            <ThresholdManager v-else-if="activeTab === 'threshold'" />
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
