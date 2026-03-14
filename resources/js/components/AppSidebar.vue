<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { FileText, FunctionSquare, LayoutGrid, TrendingUp } from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, trending, parameters, reports } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Trending',
        href: trending(),
        icon: TrendingUp,
    },
    {
        title: 'Parameters',
        href: parameters(),
        icon: FunctionSquare,
    },
    {
        title: 'Reports',
        href: reports(),
        icon: FileText,
    },
];
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="inset"
        class="border-sidebar-border/80 bg-[linear-gradient(180deg,rgba(17,20,27,0.98),rgba(11,14,20,0.98))] shadow-[0_30px_80px_-55px_rgba(0,0,0,0.95)]"
    >
        <SidebarHeader class="border-b border-sidebar-border/70 px-2 pb-4 pt-3">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="rounded-2xl border border-sidebar-border/80 bg-[linear-gradient(145deg,rgba(32,36,45,0.95),rgba(18,21,28,0.98))] px-3 py-3 shadow-[inset_0_1px_0_rgba(255,255,255,0.04),0_20px_40px_-34px_rgba(0,0,0,0.95)]"
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
