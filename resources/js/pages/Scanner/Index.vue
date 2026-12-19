<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    // SelectGroup,
    SelectItem,
    // SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/AppLayout.vue';
import { route } from '@/utils/route';
import { useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { Html5Qrcode } from 'html5-qrcode';
import {
    AlertTriangle,
    ArrowDownLeft,
    ArrowUpRight,
    Loader2,
    QrCode,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps<{
    locations: Array<{ id: number; name: string; code: string }>;
}>();

const scannedResult = ref<string | null>(null);
const manualSku = ref<string>('');
const scannerObj = ref<Html5Qrcode | null>(null);
const isCameraRunning = ref(false);
const isLoadingProduct = ref(false);
const productData = ref<any>(null);
const isActionModalOpen = ref(false);

const form = useForm({
    type: 'in', // 'in', 'out', or 'transfer'
    product_id: null as number | null,
    location_id: '' as string | number, // From location
    to_location_id: '' as string | number, // To location (for transfer)
    quantity: 1,
    receiver: '',
    note: '',
});

// Sound Effect (Beep)
const playBeep = () => {
    const audio = new Audio('/sounds/beep.mp3');
    audio.play().catch((e) => console.log('Audio play failed', e));
};

// Start Scanner
const startScanner = async () => {
    if (scannerObj.value) {
        await stopScanner();
    }
    const html5QrCode = new Html5Qrcode('reader');
    scannerObj.value = html5QrCode;
    const config = { fps: 10, qrbox: { width: 250, height: 250 } };

    try {
        await html5QrCode.start(
            { facingMode: 'environment' },
            config,
            onScanSuccess,
            () => {},
        );
        isCameraRunning.value = true;
    } catch (err) {
        console.error('Error starting scanner', err);
        alert('Camera permission denied or not available.');
    }
};

const stopScanner = async () => {
    if (scannerObj.value && isCameraRunning.value) {
        await scannerObj.value.stop();
        scannerObj.value.clear();
        isCameraRunning.value = false;
    }
};

const onScanSuccess = async (decodedText: string) => {
    if (isActionModalOpen.value || isLoadingProduct.value) return;
    playBeep();
    await stopScanner();
    scannedResult.value = decodedText;
    fetchProductDetails(decodedText);
};

const fetchProductDetails = async (sku: string) => {
    isLoadingProduct.value = true;
    try {
        const url = route('api.product.lookup', { sku });
        console.log('Fetching product from URL:', url); // Debug log
        const response = await axios.get(url);
        productData.value = response.data;

        form.product_id = productData.value.id;
        form.quantity = 1;
        form.receiver = '';
        form.to_location_id = ''; // Reset destination
        form.note = '';

        if (props.locations.length > 0) {
            form.location_id = String(props.locations[0].id);
        }

        isActionModalOpen.value = true;
    } catch {
        alert('Product not found! SKU: ' + sku);
        startScanner();
    } finally {
        isLoadingProduct.value = false;
    }
};

const handleModalClose = (isOpen: boolean) => {
    isActionModalOpen.value = isOpen;
    if (!isOpen) {
        productData.value = null;
        manualSku.value = '';
        generalError.value = ''; // Clear general error
        // Reset form completely
        form.reset();
        form.type = 'in'; // Reset to default
        startScanner();
    }
};

const handleManualInput = () => {
    if (manualSku.value.trim()) {
        stopScanner();
        fetchProductDetails(manualSku.value.trim());
    }
};

// Add error handling state
const generalError = ref<string>('');

const submitTransaction = () => {
    generalError.value = ''; // Clear previous errors

    form.post(route('transactions.store'), {
        onSuccess: () => {
            handleModalClose(false);
        },
        onError: (errors) => {
            console.error('Transaction error:', errors);
            // Handle general error if exists
            if ('error' in errors) {
                generalError.value = errors.error as string;
            }
        },
    });
};

const currentTotalStock = computed(() => {
    if (!productData.value || !productData.value.inventories) return 0;
    return productData.value.inventories.reduce(
        (sum: number, inv: any) => sum + inv.quantity,
        0,
    );
});

// Low Stock Logic
const isLowStock = computed(() => {
    if (!productData.value) return false;
    return currentTotalStock.value <= productData.value.min_stock;
});

// Get stock for specific location
const getLocationStock = (locationId: number): number => {
    if (!productData.value?.inventories) return 0;
    const inventory = productData.value.inventories.find(
        (inv: any) => inv.location?.id === locationId,
    );
    return inventory?.quantity || 0;
};

onMounted(() => {
    startScanner();
});

onUnmounted(() => {
    stopScanner();
});

const breadcrumbs = [
    {
        title: 'Scanner',
        href: '/scanner',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-md space-y-4 p-4">
            <Card
                class="modern-shadow relative h-[400px] overflow-hidden border-0 bg-black shadow-lg"
            >
                <div id="reader" class="h-full w-full bg-black"></div>
                <div
                    v-if="isCameraRunning"
                    class="pointer-events-none absolute inset-0 flex items-center justify-center"
                >
                    <div
                        class="relative h-64 w-64 rounded-lg border-2 border-white/50"
                    >
                        <div
                            class="absolute top-0 left-0 -mt-1 -ml-1 h-8 w-8 border-t-4 border-l-4 border-blue-400"
                        ></div>
                        <div
                            class="absolute top-0 right-0 -mt-1 -mr-1 h-8 w-8 border-t-4 border-r-4 border-blue-400"
                        ></div>
                        <div
                            class="absolute bottom-0 left-0 -mb-1 -ml-1 h-8 w-8 border-b-4 border-l-4 border-blue-400"
                        ></div>
                        <div
                            class="absolute right-0 bottom-0 -mr-1 -mb-1 h-8 w-8 border-r-4 border-b-4 border-blue-400"
                        ></div>
                    </div>
                </div>

                <div
                    v-if="!isCameraRunning && !isLoadingProduct"
                    class="absolute inset-0 flex flex-col items-center justify-center space-y-2 text-white"
                >
                    <QrCode class="h-12 w-12 opacity-50" />
                    <p class="text-sm text-gray-400">Camera Paused</p>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="startScanner"
                        class="glass mt-2 border-white/20 text-white hover:bg-white/20"
                    >
                        Resume Camera
                    </Button>
                </div>

                <div
                    v-if="isLoadingProduct"
                    class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-black/80 text-white"
                >
                    <Loader2
                        class="mb-2 h-10 w-10 animate-spin text-blue-400"
                    />
                    <p>Fetching Product...</p>
                </div>
            </Card>

            <div class="space-y-3 text-center text-sm text-gray-600">
                <p>Point camera at a product QR code to start.</p>

                <div class="border-t border-blue-100/50 pt-3">
                    <p class="mb-2 text-xs">
                        Or enter SKU manually for testing:
                    </p>
                    <div class="flex gap-2">
                        <Input
                            v-model="manualSku"
                            placeholder="Enter SKU (e.g. COMP-SNY-001)"
                            class="glass text-sm"
                            @keyup.enter="handleManualInput"
                        />
                        <Button
                            size="sm"
                            @click="handleManualInput"
                            :disabled="!manualSku || isLoadingProduct"
                            class="bg-blue-600 hover:bg-blue-700"
                        >
                            Go
                        </Button>
                    </div>
                </div>
            </div>

            <Dialog :open="isActionModalOpen" @update:open="handleModalClose">
                <DialogContent
                    class="glass-card max-h-[90vh] overflow-y-auto sm:max-w-lg"
                >
                    <DialogHeader>
                        <DialogTitle class="gradient-text"
                            >Process Item</DialogTitle
                        >
                        <DialogDescription v-if="productData">
                            <span class="font-bold text-gray-900">{{
                                productData.sku
                            }}</span>
                            - {{ productData.name }}
                        </DialogDescription>
                    </DialogHeader>

                    <div class="max-h-[60vh] space-y-4 overflow-y-auto pr-2">
                        <div
                            v-if="productData"
                            class="space-y-3 rounded-lg border border-blue-100/50 bg-blue-50/30 p-4"
                        >
                            <div class="flex items-center justify-between">
                                <h3 class="font-semibold text-slate-900">
                                    Product Details
                                </h3>
                                <Badge variant="outline" class="font-mono">{{
                                    productData.sku
                                }}</Badge>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2"
                            >
                                <div class="space-y-2">
                                    <div v-if="productData.brand">
                                        <span class="text-slate-500"
                                            >Brand:</span
                                        >
                                        <p class="font-medium text-slate-900">
                                            {{ productData.brand.name }}
                                        </p>
                                    </div>
                                    <div v-if="productData.category">
                                        <span class="text-slate-500"
                                            >Category:</span
                                        >
                                        <p class="font-medium text-slate-900">
                                            {{ productData.category.name }}
                                        </p>
                                    </div>
                                    <div v-if="productData.description">
                                        <span class="text-slate-500"
                                            >Description:</span
                                        >
                                        <p
                                            class="text-xs leading-relaxed font-medium text-slate-900"
                                        >
                                            {{ productData.description }}
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div>
                                        <span class="text-slate-500"
                                            >Total Stock:</span
                                        >
                                        <p
                                            class="text-lg font-bold"
                                            :class="
                                                isLowStock
                                                    ? 'text-red-600'
                                                    : 'text-green-600'
                                            "
                                        >
                                            {{ currentTotalStock }}
                                            {{ productData.unit }}
                                        </p>
                                    </div>
                                    <div>
                                        <span class="text-slate-500"
                                            >Min Stock:</span
                                        >
                                        <p class="font-medium text-slate-900">
                                            {{ productData.min_stock }}
                                            {{ productData.unit }}
                                        </p>
                                    </div>
                                    <div>
                                        <span class="text-slate-500"
                                            >Unit:</span
                                        >
                                        <Badge
                                            variant="secondary"
                                            class="font-mono"
                                        >
                                            {{ productData.unit }}
                                        </Badge>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="
                                    productData.inventories &&
                                    productData.inventories.length > 0
                                "
                                class="border-t pt-3"
                            >
                                <span class="mb-2 block text-sm text-slate-500"
                                    >Stock by Location:</span
                                >
                                <div class="grid grid-cols-1 gap-2">
                                    <div
                                        v-for="inventory in productData.inventories"
                                        :key="inventory.id"
                                        class="flex items-center justify-between rounded bg-white px-3 py-2 text-sm"
                                    >
                                        <span class="font-medium">{{
                                            inventory.location?.name ||
                                            'Unknown Location'
                                        }}</span>
                                        <Badge
                                            variant="secondary"
                                            class="font-mono"
                                        >
                                            {{ inventory.quantity }}
                                            {{ productData.unit }}
                                        </Badge>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="isLowStock"
                            class="flex animate-in items-start gap-3 rounded-md border border-red-200 bg-red-50 p-3 fade-in slide-in-from-top-2"
                        >
                            <AlertTriangle
                                class="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                            />
                            <div>
                                <h4 class="text-sm font-semibold text-red-800">
                                    Low Stock Warning!
                                </h4>
                                <p class="mt-1 text-xs text-red-700">
                                    Current Stock:
                                    <span class="font-bold">{{
                                        currentTotalStock
                                    }}</span>
                                    {{ productData.unit }} (Min:
                                    {{ productData.min_stock }})
                                </p>
                            </div>
                        </div>

                        <Tabs v-model="form.type" class="w-full">
                            <TabsList class="mb-4 grid w-full grid-cols-2">
                                <TabsTrigger
                                    value="in"
                                    class="data-[state=active]:bg-green-600 data-[state=active]:text-white"
                                >
                                    <ArrowDownLeft class="mr-2 h-4 w-4" /> Stock
                                    IN
                                </TabsTrigger>
                                <TabsTrigger
                                    value="out"
                                    class="data-[state=active]:bg-orange-600 data-[state=active]:text-white"
                                >
                                    <ArrowUpRight class="mr-2 h-4 w-4" /> Stock
                                    OUT
                                </TabsTrigger>
                            </TabsList>

                            <div class="space-y-4 py-2">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">
                                        {{
                                            form.type === 'in'
                                                ? '📍 Destination Location'
                                                : '📤 Source Location'
                                        }}
                                    </label>
                                    <Select v-model="form.location_id">
                                        <SelectTrigger>
                                            <SelectValue
                                                :placeholder="
                                                    form.type === 'in'
                                                        ? 'Select destination location'
                                                        : 'Select source location'
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="loc in locations"
                                                :key="loc.id"
                                                :value="String(loc.id)"
                                                :disabled="
                                                    form.type === 'out' &&
                                                    getLocationStock(loc.id) ===
                                                        0
                                                "
                                            >
                                                <div
                                                    class="flex w-full items-center justify-between"
                                                >
                                                    <span
                                                        >{{ loc.code }} -
                                                        {{ loc.name }}</span
                                                    >
                                                    <Badge
                                                        :variant="
                                                            getLocationStock(
                                                                loc.id,
                                                            ) > 0
                                                                ? 'default'
                                                                : 'secondary'
                                                        "
                                                        class="ml-2 text-xs"
                                                    >
                                                        {{
                                                            getLocationStock(
                                                                loc.id,
                                                            )
                                                        }}
                                                        {{
                                                            productData?.unit ||
                                                            'pcs'
                                                        }}
                                                    </Badge>
                                                </div>
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <span
                                        v-if="form.errors.location_id"
                                        class="text-sm text-red-500"
                                        >{{ form.errors.location_id }}</span
                                    >

                                    <div
                                        v-if="
                                            form.type === 'out' &&
                                            form.location_id &&
                                            getLocationStock(
                                                Number(form.location_id),
                                            ) === 0
                                        "
                                        class="mt-1 rounded border border-red-200 bg-red-50 p-2 text-xs text-red-500"
                                    >
                                        ⚠️ No stock available at this location.
                                        Please select a different location.
                                    </div>

                                    <div
                                        v-if="generalError"
                                        class="mt-2 rounded border border-red-200 bg-red-50 p-2 text-sm text-red-500"
                                    >
                                        {{ generalError }}
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium"
                                            >Quantity</label
                                        >
                                        <div class="flex items-center">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                class="rounded-r-none px-3"
                                                @click="
                                                    form.quantity > 1
                                                        ? form.quantity--
                                                        : null
                                                "
                                                >-</Button
                                            >
                                            <Input
                                                type="number"
                                                v-model="form.quantity"
                                                class="rounded-none text-center"
                                                min="1"
                                            />
                                            <Button
                                                type="button"
                                                variant="outline"
                                                class="rounded-l-none px-3"
                                                @click="form.quantity++"
                                                >+</Button
                                            >
                                        </div>
                                        <span
                                            v-if="form.errors.quantity"
                                            class="text-sm text-red-500"
                                            >{{ form.errors.quantity }}</span
                                        >
                                    </div>

                                    <div
                                        class="flex flex-col justify-end space-y-2 pb-1"
                                    >
                                        <div
                                            v-if="productData"
                                            class="text-xs text-gray-500"
                                        >
                                            Unit:
                                            <span
                                                class="font-medium text-gray-900"
                                                >{{ productData.unit }}</span
                                            >
                                        </div>
                                        <div
                                            v-if="productData"
                                            class="text-xs text-indigo-600"
                                        >
                                            Total Stock: {{ currentTotalStock }}
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-if="form.type === 'out'"
                                    class="animate-in space-y-4 rounded-lg border-2 border-orange-200 bg-orange-50/20 p-4 fade-in slide-in-from-top-2"
                                >
                                    <div class="space-y-2">
                                        <label class="text-sm font-medium"
                                            >Receiver Name
                                            <span class="text-red-500"
                                                >*</span
                                            ></label
                                        >
                                        <Input
                                            v-model="form.receiver"
                                            placeholder="Who took this?"
                                            class="glass"
                                        />
                                        <span
                                            v-if="form.errors.receiver"
                                            class="text-sm text-red-500"
                                            >{{ form.errors.receiver }}</span
                                        >
                                    </div>

                                    <div
                                        class="space-y-2 rounded-lg border-2 border-dashed border-blue-200 bg-blue-50/30 p-3"
                                    >
                                        <label
                                            class="text-sm font-medium text-blue-700"
                                        >
                                            📍 Transfer To Location
                                            <span class="text-xs text-gray-400"
                                                >- Optional</span
                                            >
                                        </label>
                                        <select
                                            v-model="form.to_location_id"
                                            class="flex h-10 w-full rounded-md border border-blue-200 bg-white/80 px-3 py-2 text-sm ring-offset-white focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none"
                                        >
                                            <option value="">
                                                🏢 External
                                                (Customer/Vendor/Other)
                                            </option>
                                            <option
                                                v-for="loc in locations"
                                                :key="loc.id"
                                                :value="String(loc.id)"
                                                :disabled="
                                                    String(loc.id) ===
                                                    String(form.location_id)
                                                "
                                            >
                                                🏪 {{ loc.code }} -
                                                {{ loc.name }} ({{
                                                    getLocationStock(loc.id)
                                                }}
                                                {{
                                                    productData?.unit || 'pcs'
                                                }})
                                            </option>
                                        </select>
                                        <p
                                            class="rounded bg-blue-100/80 p-2 text-xs text-blue-600"
                                        >
                                            💡
                                            <strong>Internal Transfer:</strong>
                                            Select a location to transfer stock
                                            between branches<br />
                                            🏢
                                            <strong>External Shipment:</strong>
                                            Leave empty for customer/vendor
                                            shipments
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium"
                                        >Note (Optional)</label
                                    >
                                    <Input
                                        v-model="form.note"
                                        placeholder="Any remarks..."
                                        class="glass"
                                    />
                                </div>
                            </div>

                            <div
                                v-if="isLowStock"
                                class="flex animate-in items-start gap-3 rounded-md border border-red-200 bg-red-50/80 p-3 fade-in slide-in-from-top-2"
                            >
                                <AlertTriangle
                                    class="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                                />
                                <div>
                                    <h4
                                        class="text-sm font-semibold text-red-800"
                                    >
                                        Low Stock Warning!
                                    </h4>
                                    <p class="mt-1 text-xs text-red-700">
                                        Current Stock:
                                        <span class="font-bold">{{
                                            currentTotalStock
                                        }}</span>
                                        {{ productData.unit }} (Min:
                                        {{ productData.min_stock }})
                                    </p>
                                </div>
                            </div>
                        </Tabs>
                    </div>
                    <DialogFooter class="border-t border-blue-100/50 pt-4">
                        <Button
                            variant="outline"
                            @click="handleModalClose(false)"
                            class="glass hover:bg-blue-50/50"
                            >Cancel</Button
                        >
                        <Button
                            :class="
                                form.type === 'in'
                                    ? 'bg-green-600 hover:bg-green-700'
                                    : 'bg-orange-600 hover:bg-orange-700'
                            "
                            :disabled="
                                form.processing ||
                                (form.type === 'out' &&
                                    form.location_id &&
                                    getLocationStock(Number(form.location_id)) <
                                        form.quantity)
                            "
                            @click="submitTransaction"
                        >
                            <span v-if="form.processing">Processing...</span>
                            <span
                                v-else-if="
                                    form.type === 'out' &&
                                    form.location_id &&
                                    getLocationStock(Number(form.location_id)) <
                                        form.quantity
                                "
                            >
                                Insufficient Stock
                            </span>
                            <span v-else>
                                Confirm {{ form.type.toUpperCase() }}
                            </span>
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>

<style>
/* Hide scrollbar for scanner container if any */
#reader video {
    object-fit: cover;
    width: 100% !important;
    height: 100% !important;
    border-radius: 0.5rem;
}
</style>
