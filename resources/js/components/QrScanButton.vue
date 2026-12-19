<script setup lang="ts">
import QrScanner from '@/components/QrScanner.vue';
import { Button } from '@/components/ui/button';
import { QrCode } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    label?: string;
    variant?: 'default' | 'destructive' | 'outline' | 'secondary' | 'ghost' | 'link';
    size?: 'default' | 'sm' | 'lg' | 'icon';
    class?: string;
}>();

const emit = defineEmits<{
    (e: 'scanned', code: string): void;
    (e: 'error', message: string): void;
}>();

const isOpen = ref(false);

const openScanner = () => {
    isOpen.value = true;
};

const closeScanner = () => {
    isOpen.value = false;
};

const handleScanned = (code: string) => {
    emit('scanned', code);
    closeScanner();
};
</script>

<template>
    <Button
        :variant="variant || 'outline'"
        :size="size || 'sm'"
        @click="openScanner"
        :class="['flex items-center gap-2', props.class]"
    >
        <QrCode class="h-4 w-4" />
        <slot>{{ label || 'Scan QR' }}</slot>
    </Button>

    <QrScanner
        v-if="isOpen"
        @scanned="handleScanned"
        @close="closeScanner"
    />
</template>
