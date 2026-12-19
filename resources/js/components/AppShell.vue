<script setup lang="ts">
import { SidebarProvider } from '@/components/ui/sidebar';
import { usePage } from '@inertiajs/vue3';

interface Props {
    variant?: 'header' | 'sidebar';
}

defineProps<Props>();

const isOpen = usePage().props.sidebarOpen;
</script>

<template>
    <div
        v-if="variant === 'header'"
        class="flex min-h-screen w-full flex-col bg-gradient-to-br from-white via-blue-50/30 to-blue-100/50"
    >
        <slot />
    </div>
    <SidebarProvider
        v-else
        :default-open="isOpen"
        class="min-h-screen bg-gradient-to-br from-white via-blue-50/30 to-blue-100/50"
    >
        <slot />
    </SidebarProvider>
</template>
