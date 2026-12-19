<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Html5Qrcode } from 'html5-qrcode';
import { debounce } from 'lodash';
import { AlertCircle, Camera, Keyboard, X } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref, watch } from 'vue';

const emit = defineEmits<{
    scanned: [code: string];
    close: [];
}>();

const isScanning = ref(false);
const isLoading = ref(true);
const errorMessage = ref('');
const manualInput = ref('');
const showManualInput = ref(false);
const scannerRef = ref<HTMLElement>();
const isCameraRunning = ref(false);
let scannerObj: Html5Qrcode | null = null;

// Start Scanner (menggunakan pendekatan dari referensi code)
const startScanner = async () => {
    if (scannerObj) {
        await stopScanner();
    }

    try {
        isLoading.value = true;
        errorMessage.value = '';

        console.log('Starting QR scanner...');
        console.log('Location:', location.href);

        // Check if we're on HTTPS or localhost
        const isSecure =
            location.protocol === 'https:' ||
            location.hostname === 'localhost' ||
            location.hostname === '127.0.0.1';

        if (!isSecure) {
            errorMessage.value = `Camera access requires HTTPS or localhost.

Current URL: ${location.href}

Solutions:
• Access via: http://localhost:8000/products
• Or setup HTTPS for mobile access

Note: Browsers block camera access on non-secure connections for security reasons.`;
            isLoading.value = false;
            return;
        }

        const html5QrCode = new Html5Qrcode('qr-reader');
        scannerObj = html5QrCode;

        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
        };

        await html5QrCode.start(
            { facingMode: 'environment' }, // Prefer back camera
            config,
            onScanSuccess,
            () => {}, // onScanFailure - empty function to avoid console spam
        );

        isCameraRunning.value = true;
        isScanning.value = true;
        isLoading.value = false;
        console.log('Camera started successfully');
    } catch (err) {
        console.error('Error starting scanner', err);
        errorMessage.value = `Failed to start camera: ${err}

Common solutions:
1. Allow camera access when prompted
2. Close other apps using the camera
3. Try refreshing the page
4. Use Chrome browser for best compatibility`;
        isLoading.value = false;
        isCameraRunning.value = false;
    }
};

const onScanSuccess = async (decodedText: string) => {
    console.log('QR Code scanned:', decodedText);
    await stopScanner();
    emit('scanned', decodedText);
};

const stopScanner = async () => {
    if (scannerObj && isCameraRunning.value) {
        try {
            await scannerObj.stop();
            scannerObj.clear();
            scannerObj = null;
            isCameraRunning.value = false;
            isScanning.value = false;
            console.log('Scanner stopped');
        } catch (error) {
            console.warn('Error stopping scanner:', error);
        }
    }
};

const closeScanner = () => {
    stopScanner();
    emit('close');
};

const retryScanner = () => {
    stopScanner();
    setTimeout(() => {
        startScanner();
    }, 100);
};

const toggleManualInput = () => {
    showManualInput.value = !showManualInput.value;
    if (showManualInput.value) {
        stopScanner();
    } else {
        manualInput.value = '';
        startScanner();
    }
};

const handleManualSubmit = () => {
    if (manualInput.value.trim()) {
        emit('scanned', manualInput.value.trim());
        closeScanner();
    }
};

const handleKeyPress = (event: KeyboardEvent) => {
    if (event.key === 'Enter') {
        handleManualSubmit();
    }
};

const isAutoSubmitting = ref(false);

// Auto-submit dengan debounce ketika user mengetik
const debouncedAutoSubmit = debounce(() => {
    if (manualInput.value.trim() && showManualInput.value) {
        console.log('Auto-submitting:', manualInput.value.trim());
        isAutoSubmitting.value = true;

        // Small delay untuk visual feedback
        setTimeout(() => {
            emit('scanned', manualInput.value.trim());
            closeScanner();
        }, 300);
    }
}, 800); // 800ms delay setelah user berhenti mengetik

// Watch manual input untuk auto-submit
watch(manualInput, () => {
    isAutoSubmitting.value = false; // Reset loading state
    if (manualInput.value.trim() && showManualInput.value) {
        debouncedAutoSubmit();
    }
});

onMounted(() => {
    // Small delay to ensure DOM is ready
    setTimeout(() => {
        startScanner();
    }, 200);
});

onUnmounted(() => {
    stopScanner();
});
</script>

<template>
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
    >
        <div class="w-full max-w-md rounded-lg bg-white shadow-xl">
            <div class="flex items-center justify-between border-b p-4">
                <div class="flex items-center gap-2">
                    <Camera class="h-5 w-5 text-indigo-600" />
                    <h3 class="font-semibold text-gray-900">Scan QR Code</h3>
                </div>
                <div class="flex items-center gap-2">
                    <!-- Toggle Manual Input Button -->
                    <Button
                        variant="ghost"
                        size="icon"
                        @click="toggleManualInput"
                        class="h-8 w-8"
                        :class="
                            showManualInput
                                ? 'bg-indigo-100 text-indigo-600'
                                : 'text-gray-500'
                        "
                        title="Toggle Manual Input"
                    >
                        <Keyboard class="h-4 w-4" />
                    </Button>

                    <!-- Close Button -->
                    <Button
                        variant="ghost"
                        size="icon"
                        @click="closeScanner"
                        class="h-8 w-8"
                    >
                        <X class="h-4 w-4" />
                    </Button>
                </div>
            </div>

            <div class="p-4">
                <!-- Manual Input Mode -->
                <div v-if="showManualInput" class="space-y-4">
                    <div class="text-center">
                        <Keyboard
                            class="mx-auto mb-2 h-12 w-12 text-indigo-600"
                        />
                        <h4 class="font-semibold text-gray-900">
                            Manual Input
                        </h4>
                        <p class="text-sm text-gray-600">
                            Type SKU and it will auto-submit after 0.8 seconds
                        </p>
                    </div>

                    <div class="space-y-3">
                        <div class="relative">
                            <Input
                                v-model="manualInput"
                                placeholder="Enter SKU (e.g. ELC-LGT-001)"
                                class="pr-10 text-center font-mono"
                                @keypress="handleKeyPress"
                                :disabled="isAutoSubmitting"
                                autofocus
                            />
                            <!-- Auto-submit indicator -->
                            <div
                                v-if="isAutoSubmitting"
                                class="absolute top-1/2 right-3 -translate-y-1/2 transform"
                            >
                                <div
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-indigo-600 border-t-transparent"
                                ></div>
                            </div>
                        </div>

                        <div class="flex gap-2">
                            <Button
                                variant="outline"
                                class="flex-1"
                                @click="toggleManualInput"
                                :disabled="isAutoSubmitting"
                            >
                                Back to Camera
                            </Button>
                            <Button
                                class="flex-1 bg-indigo-600 hover:bg-indigo-700"
                                @click="handleManualSubmit"
                                :disabled="
                                    !manualInput.trim() || isAutoSubmitting
                                "
                            >
                                {{
                                    isAutoSubmitting
                                        ? 'Submitting...'
                                        : 'Submit'
                                }}
                            </Button>
                        </div>
                    </div>

                    <div class="text-center text-xs text-gray-500">
                        <p v-if="!isAutoSubmitting">
                            💡 Auto-submit after 0.8s or press Enter
                        </p>
                        <p v-else class="font-medium text-indigo-600">
                            🚀 Auto-submitting...
                        </p>
                    </div>
                </div>

                <!-- Camera Scanner Mode -->
                <div v-else>
                    <div
                        id="qr-reader"
                        ref="scannerRef"
                        class="qr-scanner-container w-full"
                    ></div>

                    <!-- Loading State -->
                    <div
                        v-if="isLoading && !errorMessage"
                        class="py-8 text-center"
                    >
                        <div
                            class="mx-auto mb-4 h-8 w-8 animate-spin rounded-full border-b-2 border-indigo-600"
                        ></div>
                        <p class="text-gray-500">Initializing camera...</p>
                        <p class="mt-2 text-xs text-gray-400">
                            Please allow camera access when prompted
                        </p>
                    </div>

                    <!-- Error State -->
                    <div v-if="errorMessage" class="py-8 text-center">
                        <AlertCircle
                            class="mx-auto mb-4 h-12 w-12 text-red-500"
                        />
                        <p class="mb-4 text-sm text-red-600">
                            {{ errorMessage }}
                        </p>
                        <div class="flex justify-center gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                @click="retryScanner"
                                class="border-indigo-200 text-indigo-600 hover:bg-indigo-50"
                            >
                                Try Again
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                @click="toggleManualInput"
                                class="border-green-200 text-green-600 hover:bg-green-50"
                            >
                                Use Manual Input
                            </Button>
                        </div>
                    </div>

                    <!-- Success State -->
                    <div
                        v-if="isScanning && !isLoading && !errorMessage"
                        class="mt-4 text-center"
                    >
                        <p class="text-sm text-gray-600">
                            Position the QR code within the frame to scan
                        </p>
                        <p class="mt-2 text-xs text-gray-500">
                            Or click <Keyboard class="inline h-3 w-3" /> to
                            enter manually
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Hide file input elements */
:deep(#qr-reader__dashboard_section_csr) {
    display: none !important;
}

:deep(#qr-reader__dashboard_section_fsr) {
    display: none !important;
}

/* Hide file input button */
:deep(#qr-reader__dashboard_section_csr button) {
    display: none !important;
}

/* Hide "OR" text */
:deep(#qr-reader__dashboard_section_swaplink) {
    display: none !important;
}

/* Style the camera section */
:deep(#qr-reader__scan_region) {
    border-radius: 8px;
    overflow: hidden;
}

/* Hide permission request text */
:deep(#qr-reader__dashboard_section_csr > div) {
    display: none !important;
}

/* Hide any file-related elements */
:deep([id*='file']) {
    display: none !important;
}

/* Hide request permission text */
:deep(#qr-reader__dashboard_section_csr > div:first-child) {
    display: none !important;
}
</style>
