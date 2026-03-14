<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="flex aspect-square size-9 items-center justify-center rounded-xl border border-[#d4ab76]/35 bg-[linear-gradient(145deg,rgba(216,171,114,0.96),rgba(154,101,53,0.88))] text-sidebar-primary-foreground shadow-[0_12px_30px_-18px_rgba(192,138,82,0.6)]"
    >
        <AppLogoIcon class="size-5 fill-current text-[#11151b]" />
    </div>
    <div class="ml-2 grid flex-1 text-left text-sm">
        <span class="text-[10px] font-medium uppercase tracking-[0.16em] text-[#d5b38c]">monitoring suite</span>
        <span class="mb-0.5 truncate leading-tight font-semibold text-sidebar-foreground">DAZ CEMS</span>
    </div>
</template>
