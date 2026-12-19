<script setup lang="ts">
import QrScanButton from '@/components/QrScanButton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Pagination } from '@/components/ui/pagination';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { route } from '@/utils/route';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import { Edit2, Package, Plus, Printer, Search, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

// Define Props
const props = defineProps<{
    products: {
        data: Array<{
            id: number;
            sku: string;
            name: string;
            unit: string;
            min_stock: number;
            total_stock: number;
            condition?: string;
            stock_summary?: Record<string, number>;
            brand: { name: string };
            category: { name: string; type: string };
            inventories: Array<{
                id: number;
                quantity: number;
                location: { name: string; code: string };
            }>;
            active_loans?: Array<{
                id: number;
                borrower: { id: number; name: string; npp: string };
                quantity: number;
                loan_date: string;
            }>;
        }>;
        links: any[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    brands: Array<{ id: number; name: string; code: string }>;
    categories: Array<{ id: number; name: string; code: string; type: string }>;
    locations: Array<{ id: number; name: string; code: string }>;
    filters?: {
        search?: string;
        brand_id?: string;
        category_id?: string;
        stock_status?: string;
    };
}>();

// Get current user from Inertia page props
const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');

// QR Search Mode
const qrSearchMode = ref(false);

// Debug: Log the props to see what data we're receiving
console.log('Brands:', props.brands);
console.log('Categories:', props.categories);

// Function to calculate row number
const getRowNumber = (index: number) => {
    return (
        (props.products.current_page - 1) * props.products.per_page + index + 1
    );
};

// Search and Filter Handling
const search = ref(props.filters?.search || '');
const selectedBrand = ref(props.filters?.brand_id || '');
const selectedCategory = ref(props.filters?.category_id || '');
const selectedStockStatus = ref(props.filters?.stock_status || '');

// Apply filters function
const applyFilters = () => {
    const params: Record<string, any> = {};

    if (search.value) {
        params['filter[search]'] = search.value;
    }
    if (selectedBrand.value) {
        params['filter[brand_id]'] = selectedBrand.value;
    }
    if (selectedCategory.value) {
        params['filter[category_id]'] = selectedCategory.value;
    }
    if (selectedStockStatus.value) {
        params['filter[stock_status]'] = selectedStockStatus.value;
    }

    router.get('/products', params, { preserveState: true, replace: true });
};

// Clear filters function
const clearFilters = () => {
    search.value = '';
    selectedBrand.value = '';
    selectedCategory.value = '';
    selectedStockStatus.value = '';
    applyFilters();
};

// QR Scanner Functions
const handleQrScanned = (code: string) => {
    qrSearchMode.value = true;

    // Set the scanned code as search term
    search.value = code;
    applyFilters();
};

// Helper functions untuk kondisi
watch(
    search,
    debounce(() => {
        if (!qrSearchMode.value) {
            applyFilters();
        } else {
            // Reset qrSearchMode after the search is applied (next tick or implicitly handled)
            // Actually, if qrSearchMode is true, we already called applyFilters manually in handleQrScanned.
            // We just need to reset it eventually so user can type manually again.
            setTimeout(() => (qrSearchMode.value = false), 500);
        }
    }, 300),
);

// Watch filters immediately
watch([selectedBrand, selectedCategory, selectedStockStatus], () => {
    applyFilters();
});

// Form Handling
const form = useForm({
    id: null as number | null,
    name: '',
    brand_id: '',
    category_id: '',
    unit: 'Pcs',
    min_stock: 0,
    description: '',
    condition: 'baik',
    // Stock transaction fields
    transaction_type: 'in' as string | null, // 'in' or 'out'
    location_id: '',
    quantity: 0,
    borrower_id: '', // Only for 'out' transactions
    notes: '',
});

// Condition Change Form

// Inline editing state
const editingCondition = ref<{
    productId: number;
    fromCondition: string;
    locationId: number;
    maxQuantity: number;
} | null>(null);
const transferQuantity = ref(1);
const transferToCondition = ref('baik');
const transferLocationId = ref<number | null>(null);

// Loan Form Handling
const isEditing = ref(false);
const isSheetOpen = ref(false);

const openCreate = () => {
    form.reset();
    form.transaction_type = 'in'; // Default to stock in
    isEditing.value = false;
    isSheetOpen.value = true;
};

// Inline editing functions
const startEditingCondition = (
    product: any,
    condition: string,
    quantity: number,
) => {
    // Find the location that actually has stock for this condition
    let targetLocationId = null;

    // Look through inventories to find one with the matching condition and quantity > 0
    if (product.inventories && product.inventories.length > 0) {
        for (const inventory of product.inventories) {
            // We need to check if this inventory matches the condition we're editing
            // Since we don't have condition info in the inventory object from frontend,
            // we'll use the first location as fallback but add location selector in the form
            if (inventory.quantity > 0) {
                targetLocationId =
                    inventory.location?.id || inventory.location_id;
                break;
            }
        }
    }

    // Fallback to first location or first available location
    if (!targetLocationId) {
        targetLocationId =
            product.inventories?.[0]?.location?.id ||
            product.inventories?.[0]?.location_id ||
            props.locations?.[0]?.id;
    }

    console.log(
        'Starting edit for condition:',
        condition,
        'with quantity:',
        quantity,
    );
    console.log('Available inventories:', product.inventories);
    console.log('Selected location ID:', targetLocationId);

    editingCondition.value = {
        productId: product.id,
        fromCondition: condition,
        locationId: targetLocationId,
        maxQuantity: quantity,
    };
    transferQuantity.value = 1; // Default transfer 1 unit
    transferToCondition.value = condition === 'baik' ? 'maintenance' : 'baik'; // Smart default
    transferLocationId.value = targetLocationId;
};

const cancelEditingCondition = () => {
    editingCondition.value = null;
    transferQuantity.value = 1;
    transferToCondition.value = 'baik';
    transferLocationId.value = null;
};

const saveConditionTransfer = () => {
    if (!editingCondition.value) return;

    const { productId, fromCondition } = editingCondition.value;
    const quantity = transferQuantity.value;
    const toCondition = transferToCondition.value;
    const locationId = transferLocationId.value;

    // Debug logging
    console.log('Transfer data:', {
        productId,
        fromCondition,
        locationId,
        quantity,
        toCondition,
    });

    // Validate that we're not transferring to the same condition
    if (fromCondition === toCondition) {
        alert('Cannot transfer to the same condition');
        return;
    }

    if (!locationId) {
        alert('Please select a location');
        return;
    }

    // Create a form for the condition transfer
    const transferForm = useForm({
        product_id: productId,
        location_id: locationId,
        from_condition: fromCondition,
        to_condition: toCondition,
        quantity: quantity,
        notes: `Inline transfer: ${quantity} unit(s) from ${fromCondition} to ${toCondition}`,
    });

    console.log('Form data being sent:', transferForm.data());

    transferForm.post(route('products.change-condition'), {
        onSuccess: () => {
            console.log('Transfer successful');
            cancelEditingCondition();
        },
        onError: (errors) => {
            console.error('Transfer errors:', errors);
            cancelEditingCondition();
        },
    });
};

const openEdit = (product: any) => {
    form.id = product.id;
    form.name = product.name;
    form.brand_id = String(product.brand_id);
    form.category_id = String(product.category_id);
    form.unit = product.unit;
    form.min_stock = product.min_stock;
    form.description = product.description;
    form.condition = product.condition || 'baik';

    // Pre-fill stock info for editing
    // Default to first inventory location if available
    if (product.inventories && product.inventories.length > 0) {
        const inv = product.inventories[0];
        form.location_id = String(inv.location_id || inv.location.id); // Handle both structure
        form.quantity = inv.quantity;
    } else {
        form.location_id = '';
        form.quantity = 0;
    }
    form.transaction_type = null; // Mark as correction/update mode

    isEditing.value = true;
    isSheetOpen.value = true;
};

const submit = () => {
    if (isEditing.value && form.id) {
        form.put(route('products.update', { product: form.id }), {
            onSuccess: () => (isSheetOpen.value = false),
            onError: (errors) => {
                console.error('Update errors:', errors);
            },
        });
    } else {
        form.post(route('products.store'), {
            onSuccess: () => {
                isSheetOpen.value = false;
                form.reset();
            },
            onError: (errors) => {
                console.error('Create errors:', errors);
            },
        });
    }
};

const deleteProduct = (id: number) => {
    if (
        confirm(
            'Are you sure you want to delete this product? This action cannot be undone.',
        )
    ) {
        router.delete(route('products.destroy', { product: String(id) }));
    }
};

const printLabel = (productId: number) => {
    const url = route('products.label', { product: String(productId) });
    window.open(url, '_blank', 'width=400,height=300');
};

// Helper functions untuk kondisi
const getConditionVariant = (condition: string) => {
    switch (condition) {
        case 'baik':
            return 'default';
        case 'rusak':
            return 'destructive';
        case 'maintenance':
            return 'secondary';
        case 'hilang':
            return 'outline';
        default:
            return 'default';
    }
};

const getConditionLabel = (condition: string) => {
    switch (condition) {
        case 'baik':
            return 'Baik';
        case 'rusak':
            return 'Rusak';
        case 'maintenance':
            return 'Maintenance';
        case 'hilang':
            return 'Hilang';
        default:
            return 'Baik';
    }
};

const breadcrumbs = [
    {
        title: 'Products',
        href: '/products',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div
                class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">
                        Barang
                    </h1>
                    <p class="text-sm text-gray-500">
                        Kelola katalog barang dan inventaris Anda di sini.
                    </p>
                    <div
                        class="mt-2 flex items-center gap-2 rounded-md bg-blue-50 px-3 py-1 text-xs text-blue-600"
                    >
                        <svg
                            class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                        <span
                            >💡 <strong>Tip:</strong> Pilih lencana kondisi
                            (Baik atau Maintance) untuk memindahkan item
                        </span>
                    </div>
                </div>

                <Sheet v-model:open="isSheetOpen">
                    <SheetTrigger as-child>
                        <Button
                            @click="openCreate"
                            class="bg-indigo-600 text-white shadow-sm hover:bg-indigo-700"
                        >
                            <Plus class="mr-2 h-4 w-4" /> Tambah Barang
                        </Button>
                    </SheetTrigger>
                    <SheetContent class="overflow-y-auto p-6 sm:max-w-lg">
                        <SheetHeader class="pb-4">
                            <SheetTitle
                                class="text-xl font-semibold text-indigo-700"
                                >{{
                                    isEditing ? 'Edit Product' : 'New Product'
                                }}</SheetTitle
                            >
                            <SheetDescription class="text-gray-600">
                                Lengkapi detail produk. SKU dihasilkan otomatis
                                dari Brand dan Kategori.
                            </SheetDescription>
                        </SheetHeader>

                        <form @submit.prevent="submit" class="grid gap-6 py-2">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Kategori</label
                                    >
                                    <Select v-model="form.category_id">
                                        <SelectTrigger
                                            class="border-white/30 bg-white/50 backdrop-blur-sm"
                                        >
                                            <SelectValue
                                                placeholder="Select..."
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="cat in categories"
                                                :key="cat.id"
                                                :value="String(cat.id)"
                                            >
                                                {{ cat.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <span
                                        v-if="form.errors.category_id"
                                        class="text-sm text-red-500"
                                        >{{ form.errors.category_id }}</span
                                    >
                                </div>

                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Brand</label
                                    >
                                    <Select v-model="form.brand_id">
                                        <SelectTrigger
                                            class="border-white/30 bg-white/50 backdrop-blur-sm"
                                        >
                                            <SelectValue
                                                placeholder="Select..."
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="brand in brands"
                                                :key="brand.id"
                                                :value="String(brand.id)"
                                            >
                                                {{ brand.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <span
                                        v-if="form.errors.brand_id"
                                        class="text-sm text-red-500"
                                        >{{ form.errors.brand_id }}</span
                                    >
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700"
                                    >Nama Barang</label
                                >
                                <Input
                                    v-model="form.name"
                                    placeholder="e.g. Wireless Mouse M105"
                                    class="border-white/30 bg-white/50 backdrop-blur-sm"
                                    required
                                />
                                <span
                                    v-if="form.errors.name"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.name }}</span
                                >
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Unit (UoM)</label
                                    >
                                    <Input
                                        v-model="form.unit"
                                        placeholder="e.g. Pcs, Box, Set"
                                        class="border-white/30 bg-white/50 backdrop-blur-sm"
                                        required
                                    />
                                    <span
                                        v-if="form.errors.unit"
                                        class="text-sm text-red-500"
                                        >{{ form.errors.unit }}</span
                                    >
                                </div>

                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Min Stock Alert</label
                                    >
                                    <Input
                                        type="number"
                                        v-model="form.min_stock"
                                        min="0"
                                        class="border-white/30 bg-white/50 backdrop-blur-sm"
                                        required
                                    />
                                    <span
                                        v-if="form.errors.min_stock"
                                        class="text-sm text-red-500"
                                        >{{ form.errors.min_stock }}</span
                                    >
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700"
                                    >Kondisi Barang</label
                                >
                                <Select v-model="form.condition">
                                    <SelectTrigger
                                        class="border-white/30 bg-white/50 backdrop-blur-sm"
                                    >
                                        <SelectValue
                                            placeholder="Pilih kondisi..."
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="baik">
                                            ✅ Baik
                                        </SelectItem>
                                        <SelectItem value="rusak">
                                            ❌ Rusak
                                        </SelectItem>
                                        <SelectItem value="maintenance">
                                            🔧 Maintenance
                                        </SelectItem>
                                        <SelectItem value="hilang">
                                            ❓ Hilang
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <span
                                    v-if="form.errors.condition"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.condition }}</span
                                >
                            </div>

                            <!-- Stock Transaction Section -->
                            <div class="border-t border-gray-200 pt-4">
                                <h3
                                    class="mb-4 text-lg font-medium text-gray-900"
                                >
                                    {{
                                        isEditing
                                            ? 'Stock Adjustment'
                                            : 'Stock Transaction'
                                    }}
                                </h3>

                                <div v-if="!isEditing" class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Transaction Type</label
                                    >
                                    <Select v-model="form.transaction_type">
                                        <SelectTrigger
                                            class="border-white/30 bg-white/50 backdrop-blur-sm"
                                        >
                                            <SelectValue
                                                placeholder="Select transaction type..."
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="in"
                                                >📦 Stock In (Barang
                                                Masuk)</SelectItem
                                            >
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-2">
                                        <label
                                            class="text-sm font-medium text-gray-700"
                                            >Lokasi</label
                                        >
                                        <Select v-model="form.location_id">
                                            <SelectTrigger
                                                class="border-white/30 bg-white/50 backdrop-blur-sm"
                                            >
                                                <SelectValue
                                                    placeholder="Select location..."
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="location in locations"
                                                    :key="location.id"
                                                    :value="String(location.id)"
                                                >
                                                    {{ location.name }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <span
                                            v-if="form.errors.location_id"
                                            class="text-sm text-red-500"
                                        >
                                            {{ form.errors.location_id }}
                                        </span>
                                    </div>

                                    <div class="space-y-2">
                                        <label
                                            class="text-sm font-medium text-gray-700"
                                            >{{
                                                isEditing
                                                    ? 'Current Quantity'
                                                    : 'Quantity'
                                            }}</label
                                        >
                                        <Input
                                            type="number"
                                            v-model="form.quantity"
                                            min="0"
                                            placeholder="0"
                                            class="border-white/30 bg-white/50 backdrop-blur-sm"
                                            required
                                        />
                                        <span
                                            v-if="form.errors.quantity"
                                            class="text-sm text-red-500"
                                        >
                                            {{ form.errors.quantity }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 flex gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="flex-1 border-white/30 bg-white/50 backdrop-blur-sm hover:bg-white/70"
                                    @click="isSheetOpen = false"
                                    >Batal</Button
                                >
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex-1 bg-indigo-600 text-white shadow-lg hover:bg-indigo-700"
                                >
                                    {{
                                        isEditing
                                            ? 'Save Product'
                                            : 'Create Product'
                                    }}
                                </Button>
                            </div>
                        </form>
                    </SheetContent>
                </Sheet>
            </div>

            <!-- Content -->
            <Card class="border-gray-200 shadow-sm">
                <CardHeader class="pb-3">
                    <div class="flex flex-col gap-4">
                        <div class="flex items-center justify-between">
                            <CardTitle class="text-lg font-medium"
                                >Barang Katalog</CardTitle
                            >
                            <div class="flex items-center gap-2">
                                <!-- QR Scanner Button -->
                                <QrScanButton
                                    @scanned="handleQrScanned"
                                    class="border-indigo-200 text-indigo-600 hover:bg-indigo-50"
                                />

                                <!-- Search Input -->
                                <div class="relative w-full max-w-xs">
                                    <Search
                                        class="absolute top-2.5 left-2.5 h-4 w-4 text-gray-400"
                                    />
                                    <Input
                                        v-model="search"
                                        type="search"
                                        placeholder="Search products..."
                                        class="bg-gray-50 pl-9 focus:bg-white"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Filters -->
                        <div class="flex flex-wrap items-center gap-3">
                            <!-- Brand Filter -->
                            <div class="min-w-[150px]">
                                <select
                                    v-model="selectedBrand"
                                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none"
                                >
                                    <option value="">All Brands</option>
                                    <option
                                        v-for="brand in brands"
                                        :key="brand.id"
                                        :value="String(brand.id)"
                                    >
                                        {{ brand.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Category Filter -->
                            <div class="min-w-[150px]">
                                <select
                                    v-model="selectedCategory"
                                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none"
                                >
                                    <option value="">All Categories</option>
                                    <option
                                        v-for="category in categories"
                                        :key="category.id"
                                        :value="String(category.id)"
                                    >
                                        {{ category.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Stock Status Filter -->
                            <div class="min-w-[150px]">
                                <select
                                    v-model="selectedStockStatus"
                                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none"
                                >
                                    <option value="">All Stock</option>
                                    <option value="in_stock">In Stock</option>
                                    <option value="low_stock">Low Stock</option>
                                    <option value="out_of_stock">
                                        Stock Habis
                                    </option>
                                </select>
                            </div>

                            <!-- Clear Filters Button -->
                            <Button
                                v-if="
                                    selectedBrand ||
                                    selectedCategory ||
                                    selectedStockStatus ||
                                    search
                                "
                                variant="outline"
                                size="sm"
                                @click="clearFilters"
                                class="h-9"
                            >
                                Hapus Filters
                            </Button>
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    <!-- Filter Results Info -->
                    <div
                        v-if="
                            search ||
                            selectedBrand ||
                            selectedCategory ||
                            selectedStockStatus
                        "
                        class="mb-4 flex flex-wrap items-center gap-2"
                    >
                        <span class="text-sm text-gray-600">Filtered by:</span>
                        <Badge
                            v-if="search"
                            variant="secondary"
                            class="text-xs"
                        >
                            Search: "{{ search }}"
                        </Badge>
                        <Badge
                            v-if="selectedBrand"
                            variant="secondary"
                            class="text-xs"
                        >
                            Brand:
                            {{
                                brands.find(
                                    (b) => String(b.id) === selectedBrand,
                                )?.name
                            }}
                        </Badge>
                        <Badge
                            v-if="selectedCategory"
                            variant="secondary"
                            class="text-xs"
                        >
                            Kategori:
                            {{
                                categories.find(
                                    (c) => String(c.id) === selectedCategory,
                                )?.name
                            }}
                        </Badge>
                        <Badge
                            v-if="selectedStockStatus"
                            variant="secondary"
                            class="text-xs"
                        >
                            Stock:
                            {{
                                selectedStockStatus
                                    .replace('_', ' ')
                                    .replace(/\b\w/g, (l) => l.toUpperCase())
                            }}
                        </Badge>
                    </div>

                    <div
                        class="overflow-hidden rounded-md border border-gray-100"
                    >
                        <Table>
                            <TableHeader class="bg-gray-50">
                                <TableRow>
                                    <TableHead class="w-[60px]">#</TableHead>
                                    <TableHead class="w-[120px]">SKU</TableHead>
                                    <TableHead>Product Name</TableHead>
                                    <TableHead>Category / Brand</TableHead>
                                    <TableHead class="w-[120px] text-center">
                                        <div class="flex flex-col items-center">
                                            <span>Kondisi</span>
                                            <span
                                                class="text-xs font-normal text-gray-400"
                                            >
                                                (klik untuk pindah kondisi)
                                            </span>
                                        </div>
                                    </TableHead>
                                    <TableHead class="w-[120px] text-center"
                                        >Distribusi Lokasi</TableHead
                                    >
                                    <TableHead class="w-[100px] text-center"
                                        >Stock</TableHead
                                    >
                                    <TableHead class="w-[120px] text-center"
                                        >Aksi</TableHead
                                    >
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(product, index) in products.data"
                                    :key="product.id"
                                    class="hover:bg-gray-50/50"
                                >
                                    <TableCell
                                        class="text-center font-mono text-sm text-gray-500"
                                    >
                                        {{ getRowNumber(index) }}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant="outline"
                                            class="border-gray-300 bg-gray-50 font-mono text-gray-800"
                                        >
                                            {{ product.sku }}
                                        </Badge>
                                    </TableCell>

                                    <TableCell>
                                        <div class="font-medium text-gray-900">
                                            {{ product.name }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ product.unit }}
                                        </div>
                                    </TableCell>

                                    <TableCell>
                                        <div class="text-sm text-gray-700">
                                            {{ product.category.name }}
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            {{ product.brand.name }}
                                        </div>
                                    </TableCell>

                                    <!-- Kondisi -->
                                    <TableCell class="text-center">
                                        <div
                                            class="flex flex-col items-center gap-1"
                                        >
                                            <template
                                                v-for="(
                                                    qty, condition
                                                ) in product.stock_summary"
                                                :key="condition"
                                            >
                                                <div
                                                    v-if="qty > 0"
                                                    class="relative"
                                                >
                                                    <!-- Editing Mode -->
                                                    <div
                                                        v-if="
                                                            editingCondition?.productId ===
                                                                product.id &&
                                                            editingCondition?.fromCondition ===
                                                                condition
                                                        "
                                                        class="flex min-w-[200px] flex-col gap-1 rounded border bg-white p-2 shadow-lg"
                                                    >
                                                        <div
                                                            class="text-xs font-medium text-gray-700"
                                                        >
                                                            Transfer from
                                                            {{
                                                                getConditionLabel(
                                                                    String(
                                                                        condition,
                                                                    ),
                                                                )
                                                            }}
                                                        </div>

                                                        <div
                                                            class="flex items-center gap-1"
                                                        >
                                                            <label
                                                                class="text-xs text-gray-600"
                                                                >Qty:</label
                                                            >
                                                            <Input
                                                                v-model.number="
                                                                    transferQuantity
                                                                "
                                                                type="number"
                                                                min="1"
                                                                :max="
                                                                    editingCondition?.maxQuantity
                                                                "
                                                                class="h-6 w-12 text-center text-xs"
                                                                @keyup.enter="
                                                                    saveConditionTransfer
                                                                "
                                                                @keyup.escape="
                                                                    cancelEditingCondition
                                                                "
                                                            />
                                                            <span
                                                                class="text-xs text-gray-500"
                                                            >
                                                                /
                                                                {{
                                                                    editingCondition?.maxQuantity
                                                                }}
                                                            </span>
                                                        </div>

                                                        <div
                                                            class="flex items-center gap-1"
                                                        >
                                                            <label
                                                                class="text-xs text-gray-600"
                                                                >From:</label
                                                            >
                                                            <Select
                                                                v-model="
                                                                    transferLocationId
                                                                "
                                                            >
                                                                <SelectTrigger
                                                                    class="h-6 text-xs"
                                                                >
                                                                    <SelectValue />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    <SelectItem
                                                                        v-for="location in locations"
                                                                        :key="
                                                                            location.id
                                                                        "
                                                                        :value="
                                                                            String(
                                                                                location.id,
                                                                            )
                                                                        "
                                                                    >
                                                                        {{
                                                                            location.name
                                                                        }}
                                                                    </SelectItem>
                                                                </SelectContent>
                                                            </Select>
                                                        </div>

                                                        <div
                                                            class="flex items-center gap-1"
                                                        >
                                                            <label
                                                                class="text-xs text-gray-600"
                                                                >To:</label
                                                            >
                                                            <Select
                                                                v-model="
                                                                    transferToCondition
                                                                "
                                                            >
                                                                <SelectTrigger
                                                                    class="h-6 text-xs"
                                                                >
                                                                    <SelectValue />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    <SelectItem
                                                                        v-for="cond in [
                                                                            'baik',
                                                                            'rusak',
                                                                            'maintenance',
                                                                            'hilang',
                                                                        ]"
                                                                        :key="
                                                                            cond
                                                                        "
                                                                        :value="
                                                                            cond
                                                                        "
                                                                        :disabled="
                                                                            cond ===
                                                                            condition
                                                                        "
                                                                    >
                                                                        {{
                                                                            getConditionLabel(
                                                                                cond,
                                                                            )
                                                                        }}
                                                                    </SelectItem>
                                                                </SelectContent>
                                                            </Select>
                                                        </div>

                                                        <div class="flex gap-1">
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                class="h-6 flex-1 text-xs text-green-600"
                                                                @click="
                                                                    saveConditionTransfer
                                                                "
                                                            >
                                                                Transfer
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                class="h-6 flex-1 text-xs text-red-600"
                                                                @click="
                                                                    cancelEditingCondition
                                                                "
                                                            >
                                                                Batal
                                                            </Button>
                                                        </div>
                                                    </div>

                                                    <!-- Display Mode -->
                                                    <Badge
                                                        v-else
                                                        :variant="
                                                            getConditionVariant(
                                                                condition,
                                                            )
                                                        "
                                                        class="group relative w-max cursor-pointer border-dashed text-xs font-medium transition-all duration-200 hover:scale-105 hover:border-solid hover:opacity-80"
                                                        @click="
                                                            startEditingCondition(
                                                                product,
                                                                String(
                                                                    condition,
                                                                ),
                                                                qty,
                                                            )
                                                        "
                                                        :title="`🔄 Klik untuk memindahkan item dari ${getConditionLabel(condition)} ke kondisi lain`"
                                                    >
                                                        <div
                                                            class="flex items-center gap-1"
                                                        >
                                                            {{
                                                                getConditionLabel(
                                                                    condition,
                                                                )
                                                            }}: {{ qty }}
                                                            <svg
                                                                class="h-3 w-3 opacity-50 transition-opacity group-hover:opacity-100"
                                                                fill="none"
                                                                stroke="currentColor"
                                                                viewBox="0 0 24 24"
                                                            >
                                                                <path
                                                                    stroke-linecap="round"
                                                                    stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M8 7h12m0 0l-4-4m4 4l-4 4m06H4m0 0l4 4m-4-4l4-4"
                                                                />
                                                            </svg>
                                                        </div>
                                                    </Badge>
                                                </div>
                                            </template>
                                            <span
                                                v-if="
                                                    !product.stock_summary ||
                                                    Object.values(
                                                        product.stock_summary,
                                                    ).every((q) => q === 0)
                                                "
                                                class="text-xs text-gray-400"
                                                title="No items available to transfer"
                                            >
                                                📦 Stock habis
                                            </span>
                                        </div>
                                    </TableCell>

                                    <!-- Distribusi Lokasi -->
                                    <TableCell class="text-center">
                                        <div
                                            v-if="
                                                (product as any)
                                                    .location_distribution &&
                                                (product as any)
                                                    .location_distribution
                                                    .length > 0
                                            "
                                            class="w-full"
                                        >
                                            <!-- Dropdown Select -->
                                            <select
                                                class="w-full cursor-pointer rounded border border-gray-300 bg-white px-2 py-1 text-xs hover:bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                                @change="() => {}"
                                            >
                                                <!-- Default option showing primary location -->
                                                <option value="" selected>
                                                    {{
                                                        (product as any)
                                                            .location_distribution[0]
                                                            .location_name
                                                    }}
                                                    ({{
                                                        (
                                                            product as any
                                                        ).location_distribution.reduce(
                                                            (
                                                                total: number,
                                                                loc: any,
                                                            ) =>
                                                                total +
                                                                loc.quantity,
                                                            0,
                                                        )
                                                    }}
                                                    {{ product.unit }})
                                                </option>

                                                <!-- Separator -->
                                                <option disabled>
                                                    ──────────────
                                                </option>

                                                <!-- All locations breakdown -->
                                                <option
                                                    v-for="(
                                                        location, index
                                                    ) in (product as any)
                                                        .location_distribution"
                                                    :key="index"
                                                    :value="index"
                                                    disabled
                                                    :class="{
                                                        'text-green-700':
                                                            location.type ===
                                                            'inventory',
                                                        'text-red-700':
                                                            location.type ===
                                                            'borrowed',
                                                    }"
                                                >
                                                    {{ location.icon }}
                                                    {{
                                                        location.location_name
                                                    }}: {{ location.quantity }}
                                                    {{ product.unit }}
                                                    {{
                                                        location.type ===
                                                        'borrowed'
                                                            ? '(Dipinjam)'
                                                            : '(Tersedia)'
                                                    }}
                                                </option>
                                            </select>

                                            <!-- Status indicators below dropdown -->
                                            <div
                                                class="mt-1 flex flex-wrap justify-center gap-1"
                                            >
                                                <template
                                                    v-for="(
                                                        location, index
                                                    ) in (product as any)
                                                        .location_distribution"
                                                    :key="index"
                                                >
                                                    <Badge
                                                        :variant="
                                                            location.type ===
                                                            'borrowed'
                                                                ? 'destructive'
                                                                : 'secondary'
                                                        "
                                                        class="px-1 py-0 text-xs"
                                                        :title="
                                                            location.details
                                                        "
                                                    >
                                                        {{ location.icon }}
                                                        {{ location.quantity }}
                                                    </Badge>
                                                </template>
                                            </div>
                                        </div>
                                        <div
                                            v-else
                                            class="text-xs text-gray-400"
                                        >
                                            Tidak ada distribusi lokasi
                                        </div>
                                    </TableCell>

                                    <!-- Current Stock -->
                                    <TableCell class="text-center">
                                        <div class="flex flex-col items-center">
                                            <Badge
                                                :variant="
                                                    (product.total_stock ||
                                                        0) <= product.min_stock
                                                        ? 'destructive'
                                                        : 'default'
                                                "
                                                class="font-bold"
                                            >
                                                {{ product.total_stock || 0 }}
                                                {{ product.unit }}
                                            </Badge>
                                            <div
                                                v-if="
                                                    product.inventories &&
                                                    product.inventories.length >
                                                        0
                                                "
                                                class="mt-1 text-xs text-gray-400"
                                            >
                                                {{ product.inventories.length }}
                                                location(s)
                                            </div>
                                        </div>
                                    </TableCell>

                                    <!-- Borrower -->

                                    <!-- Actions -->
                                    <TableCell class="text-right">
                                        <div class="flex justify-end gap-1">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-indigo-600 hover:bg-indigo-50"
                                                title="Edit Product"
                                                @click="openEdit(product)"
                                            >
                                                <Edit2 class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-indigo-600 hover:bg-indigo-50"
                                                title="Print QR Label"
                                                @click="printLabel(product.id)"
                                            >
                                                <Printer class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                v-if="isAdmin"
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-gray-400 hover:bg-red-50 hover:text-red-600"
                                                title="Delete Product"
                                                @click="
                                                    deleteProduct(product.id)
                                                "
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>

                                <TableRow v-if="products.data.length === 0">
                                    <TableCell
                                        colspan="9"
                                        class="h-64 text-center"
                                    >
                                        <div
                                            class="flex flex-col items-center justify-center space-y-3"
                                        >
                                            <div
                                                class="rounded-full bg-gray-100 p-3"
                                            >
                                                <Package
                                                    class="h-8 w-8 text-gray-400"
                                                />
                                            </div>
                                            <div class="space-y-1">
                                                <h3
                                                    class="font-semibold text-gray-900"
                                                >
                                                    Barang tidak ditemukan
                                                </h3>
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    Buat barang baru untuk mulai
                                                    mengelola inventaris Anda.qr
                                                    Scan untuk tracking barang
                                                    lebih mudah.
                                                </p>
                                            </div>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <!-- Pagination -->
                    <div class="mt-6">
                        <Pagination :data="products" />
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
