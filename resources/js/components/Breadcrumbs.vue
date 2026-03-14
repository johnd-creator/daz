<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

type Props = {
    breadcrumbs: BreadcrumbItemType[];
    tone?: 'default' | 'dashboard-premium';
};

withDefaults(defineProps<Props>(), {
    tone: 'default',
});
</script>

<template>
    <Breadcrumb :class="tone === 'dashboard-premium' ? 'text-slate-300' : ''">
        <BreadcrumbList :class="tone === 'dashboard-premium' ? 'text-[13px] text-slate-400' : ''">
            <template v-for="(item, index) in breadcrumbs" :key="index">
                <BreadcrumbItem>
                    <template v-if="index === breadcrumbs.length - 1">
                        <BreadcrumbPage :class="tone === 'dashboard-premium' ? 'font-medium text-[#f1dec6]' : ''">{{ item.title }}</BreadcrumbPage>
                    </template>
                    <template v-else>
                        <BreadcrumbLink as-child :class="tone === 'dashboard-premium' ? 'text-slate-400 hover:text-slate-200' : ''">
                            <Link :href="item.href">{{ item.title }}</Link>
                        </BreadcrumbLink>
                    </template>
                </BreadcrumbItem>
                <BreadcrumbSeparator v-if="index !== breadcrumbs.length - 1" :class="tone === 'dashboard-premium' ? 'text-slate-600' : ''" />
            </template>
        </BreadcrumbList>
    </Breadcrumb>
</template>
