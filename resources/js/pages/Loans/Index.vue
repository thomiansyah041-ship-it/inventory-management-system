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
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import Textarea from '@/components/ui/textarea.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { route } from '@/utils/route';
import { router, useForm } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import {
    ArrowLeftRight,
    CheckCircle,
    Clock,
    Package,
    Plus,
    Search,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

// Define Props
const props = withDefaults(
    defineProps<{
        loans?: {
            data: Array<{
                id: number;
                product: {
                    id: number;
                    name: string;
                    sku: string;
                    brand: { name: string };
                    category: { name: string };
                };
                borrower: {
                    id: number;
                    name: string;
                    npp: string;
                    division: string;
                };
                location: { name: string };
                user: { name: string };
                quantity: number;
                condition: string;
                notes?: string;
                loan_date: string;
                return_date?: string;
                status: string;
            }>;
            current_page?: number;
            last_page?: number;
            per_page?: number;
            total?: number;
        };
        products?: Array<{
            id: number;
            name: string;
            sku: string;
            brand: { name: string };
            inventories: Array<{
                location_id: number;
                quantity: number;
            }>;
        }>;
        borrowers?: Array<{
            id: number;
            npp: string;
            name: string;
            division: string;
        }>;
        locations?: Array<{
            id: number;
            name: string;
            code: string;
        }>;
        filters?: {
            status?: string;
            search?: string;
        };
        stats?: {
            active_loans?: number;
            total_loans_today?: number;
            total_returns_today?: number;
        };
    }>(),
    {
        loans: () => ({ data: [] }),
        products: () => [],
        borrowers: () => [],
        locations: () => [],
        filters: () => ({}),
        stats: () => ({}),
    },
);

// Search and Filter
const search = ref(props.filters?.search || '');
const selectedStatus = ref(props.filters?.status || '');

const applyFilters = () => {
    const params: Record<string, any> = {};
    if (search.value) params.search = search.value;
    if (selectedStatus.value) params.status = selectedStatus.value;
    router.get('/loans', params, { preserveState: true, replace: true });
};

watch(
    search,
    debounce(() => applyFilters(), 300),
);
watch([selectedStatus], () => applyFilters());

const handleQrScanned = (code: string) => {
    search.value = code;
    applyFilters();
};

// Form handling for new loan
const loanForm = useForm({
    product_id: null as number | null,
    borrower_id: '',
    location_id: '',
    borrower_location_id: '',
    quantity: 1,
    notes: '',
});

// Form handling for return
const returnForm = useForm({
    condition: 'baik' as string,
    location_id: '',
    notes: '',
});

const isLoanSheetOpen = ref(false);
const isReturnSheetOpen = ref(false);
const selectedLoan = ref<any>(null);

// Borrower search state
const borrowerSearchValue = ref('');

// Filtered borrowers based on search
const filteredBorrowers = computed(() => {
    if (!borrowerSearchValue.value) return [];

    const searchTerm = borrowerSearchValue.value.toLowerCase();
    return (props.borrowers || []).filter(
        (borrower) =>
            borrower.name.toLowerCase().includes(searchTerm) ||
            borrower.npp.toLowerCase().includes(searchTerm) ||
            borrower.division.toLowerCase().includes(searchTerm),
    );
});

// Selected borrower info
const selectedBorrower = computed(() => {
    if (!loanForm.borrower_id) return null;
    return props.borrowers?.find(
        (b) => b.id === parseInt(loanForm.borrower_id),
    );
});

// Selected product info
const selectedProduct = computed(() => {
    if (!loanForm.product_id) return null;
    return props.products?.find((p) => p.id === loanForm.product_id);
});

// Selected borrower location info
const selectedBorrowerLocation = computed(() => {
    if (!loanForm.borrower_location_id) return null;
    return props.locations?.find(
        (l) => l.id === parseInt(loanForm.borrower_location_id),
    );
});

// Selected product location info
const selectedProductLocation = computed(() => {
    if (!loanForm.location_id) return null;
    return props.locations?.find(
        (l) => l.id === parseInt(loanForm.location_id),
    );
});

// Auto-fill borrower location when product location is selected
watch(
    () => loanForm.location_id,
    (newLocationId) => {
        if (newLocationId && !loanForm.borrower_location_id) {
            // Auto-fill borrower location with the same as product location
            loanForm.borrower_location_id = newLocationId;
        }
    },
);

const openLoanSheet = () => {
    loanForm.reset();
    borrowerSearchValue.value = '';
    isLoanSheetOpen.value = true;
};

const openReturnSheet = (loan: any) => {
    selectedLoan.value = loan;
    returnForm.condition = 'baik';
    returnForm.notes = '';

    // Set default return location to "Gudang Kantor Pusat"
    const defaultLocation = props.locations?.find(
        (loc) =>
            loc.name.toLowerCase().includes('gudang kantor pusat') ||
            loc.name.toLowerCase().includes('pusat'),
    );
    returnForm.location_id = defaultLocation
        ? String(defaultLocation.id)
        : props.locations?.[0]?.id
          ? String(props.locations[0].id)
          : '';

    isReturnSheetOpen.value = true;
};

const submitLoan = () => {
    // Convert values to numbers
    const formData = {
        product_id: loanForm.product_id
            ? parseInt(String(loanForm.product_id))
            : null,
        borrower_id: loanForm.borrower_id
            ? parseInt(loanForm.borrower_id)
            : null,
        location_id: loanForm.location_id
            ? parseInt(loanForm.location_id)
            : null,
        borrower_location_id: loanForm.borrower_location_id
            ? parseInt(loanForm.borrower_location_id)
            : null,
        quantity: loanForm.quantity,
        notes: loanForm.notes,
    };

    console.log('Submitting loan data:', formData);

    loanForm
        .transform(() => formData)
        .post(route('loans.store'), {
            onSuccess: () => {
                isLoanSheetOpen.value = false;
                loanForm.reset();
            },
            onError: (errors) => {
                console.error('Loan submission errors:', errors);
            },
        });
};

const submitReturn = () => {
    if (selectedLoan.value) {
        returnForm.put(route('loans.return', { loan: selectedLoan.value.id }), {
            onSuccess: () => {
                isReturnSheetOpen.value = false;
                returnForm.reset();
                selectedLoan.value = null;
            },
        });
    }
};

const deleteLoan = (loanId: number) => {
    if (confirm('Apakah Anda yakin ingin menghapus catatan pinjaman ini?')) {
        router.delete(route('loans.destroy', { loan: loanId }), {
            onSuccess: () => {
                // Success message will be handled by backend
            },
            onError: (errors) => {
                console.error('Delete loan errors:', errors);
                alert('Failed to delete loan. Please try again.');
            },
        });
    }
};

// Helper functions
const getStatusBadge = (status: string) => {
    return status === 'active' ? 'default' : 'secondary';
};

const getStatusLabel = (status: string) => {
    return status === 'active' ? 'Dipinjam' : 'Dikembalikan';
};

const getConditionBadge = (condition: string) => {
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
            return 'outline';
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
            return condition;
    }
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
};

const breadcrumbs = [{ title: 'Peminjaman', href: '/loans' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Peminjaman Barang
                    </h1>
                    <p class="text-sm text-gray-500">
                        Kelola peminjaman dan pengembalian barang
                    </p>
                </div>

                <Sheet v-model:open="isLoanSheetOpen">
                    <SheetTrigger as-child>
                        <Button
                            @click="openLoanSheet"
                            class="bg-indigo-600 text-white hover:bg-indigo-700"
                        >
                            <Plus class="mr-2 h-4 w-4" />
                            Pinjam Barang
                        </Button>
                    </SheetTrigger>
                    <SheetContent class="overflow-y-auto p-6 sm:max-w-lg">
                        <SheetHeader class="pb-4">
                            <SheetTitle
                                class="text-xl font-semibold text-indigo-700"
                            >
                                Pinjam Barang Baru
                            </SheetTitle>
                            <SheetDescription class="text-gray-600">
                                Pilih barang dan peminjam. Lokasi peminjaman
                                akan otomatis berdasarkan ketersediaan barang.
                            </SheetDescription>
                        </SheetHeader>

                        <!-- Information Cards -->
                        <div
                            v-if="
                                selectedBorrower ||
                                selectedProduct ||
                                selectedBorrowerLocation ||
                                selectedProductLocation
                            "
                            class="mb-4 space-y-3 rounded-lg border border-blue-200 bg-blue-50 p-4"
                        >
                            <h4 class="text-sm font-medium text-blue-800">
                                📋 Informasi Peminjaman
                            </h4>

                            <!-- Borrower Info -->
                            <div
                                v-if="selectedBorrower"
                                class="flex items-start gap-3 rounded border bg-white p-3"
                            >
                                <div class="text-blue-600">👤</div>
                                <div class="flex-1">
                                    <div
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        {{ selectedBorrower.name }}
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        NPP: {{ selectedBorrower.npp }}
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        Divisi: {{ selectedBorrower.division }}
                                    </div>
                                </div>
                            </div>

                            <!-- Product Info -->
                            <div
                                v-if="selectedProduct"
                                class="flex items-start gap-3 rounded border bg-white p-3"
                            >
                                <div class="text-green-600">📦</div>
                                <div class="flex-1">
                                    <div
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        {{ selectedProduct.name }}
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        SKU: {{ selectedProduct.sku }}
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        Brand:
                                        {{
                                            selectedProduct.brand?.name || 'N/A'
                                        }}
                                    </div>
                                </div>
                            </div>

                            <!-- Location Info -->
                            <div
                                v-if="
                                    selectedProductLocation ||
                                    selectedBorrowerLocation
                                "
                                class="flex items-start gap-3 rounded border bg-white p-3"
                            >
                                <div class="text-purple-600">📍</div>
                                <div class="flex-1">
                                    <div
                                        v-if="selectedProductLocation"
                                        class="text-xs text-gray-600"
                                    >
                                        <span class="font-medium"
                                            >Ambil dari:</span
                                        >
                                        {{ selectedProductLocation.name }}
                                    </div>
                                    <div
                                        v-if="selectedBorrowerLocation"
                                        class="text-xs text-gray-600"
                                    >
                                        <span class="font-medium"
                                            >Digunakan di:</span
                                        >
                                        {{ selectedBorrowerLocation.name }}
                                    </div>
                                </div>
                            </div>

                            <!-- Instructions -->
                            <div
                                class="rounded bg-blue-100 p-2 text-xs text-blue-700"
                            >
                                💡 <strong>Petunjuk:</strong> Barang akan
                                diambil dari lokasi barang dan digunakan di
                                lokasi peminjam.
                            </div>
                        </div>

                        <form @submit.prevent="submitLoan" class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Barang</label
                                >
                                <Select v-model="loanForm.product_id">
                                    <SelectTrigger>
                                        <SelectValue
                                            placeholder="Pilih barang"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="product in products"
                                            :key="product.id"
                                            :value="String(product.id)"
                                        >
                                            {{ product.name }} ({{
                                                product.sku
                                            }})
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <span
                                    v-if="loanForm.errors.product_id"
                                    class="text-sm text-red-500"
                                >
                                    {{ loanForm.errors.product_id }}
                                </span>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Peminjam</label
                                >
                                <!-- Search box terpisah di atas dropdown -->
                                <div class="space-y-2">
                                    <div class="relative">
                                        <Search
                                            class="absolute top-2.5 left-2.5 h-4 w-4 text-gray-400"
                                        />
                                        <Input
                                            v-model="borrowerSearchValue"
                                            placeholder="Cari peminjam..."
                                            class="pl-9"
                                        />
                                    </div>

                                    <Select v-model="loanForm.borrower_id">
                                        <SelectTrigger>
                                            <SelectValue
                                                placeholder="Pilih peminjam"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <div
                                                class="max-h-60 overflow-y-auto"
                                            >
                                                <SelectItem
                                                    v-for="borrower in filteredBorrowers"
                                                    :key="borrower.id"
                                                    :value="String(borrower.id)"
                                                >
                                                    <div class="flex flex-col">
                                                        <span
                                                            class="font-medium"
                                                            >{{
                                                                borrower.name
                                                            }}</span
                                                        >
                                                        <span
                                                            class="text-sm text-gray-500"
                                                        >
                                                            {{ borrower.npp }} •
                                                            {{
                                                                borrower.division
                                                            }}
                                                        </span>
                                                    </div>
                                                </SelectItem>

                                                <!-- Pesan jika tidak ada hasil -->
                                                <div
                                                    v-if="
                                                        filteredBorrowers.length ===
                                                            0 &&
                                                        borrowerSearchValue
                                                    "
                                                    class="p-4 text-center text-sm text-gray-500"
                                                >
                                                    Tidak ada peminjam ditemukan
                                                </div>

                                                <!-- Pesan jika belum search -->
                                                <div
                                                    v-if="
                                                        filteredBorrowers.length ===
                                                            0 &&
                                                        !borrowerSearchValue
                                                    "
                                                    class="p-4 text-center text-sm text-gray-500"
                                                >
                                                    Ketik di atas untuk mencari
                                                    peminjam
                                                </div>
                                            </div>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <span
                                    v-if="loanForm.errors.borrower_id"
                                    class="text-sm text-red-500"
                                >
                                    {{ loanForm.errors.borrower_id }}
                                </span>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Lokasi Barang</label
                                >
                                <Select v-model="loanForm.location_id">
                                    <SelectTrigger>
                                        <SelectValue
                                            placeholder="Pilih lokasi barang yang akan dipinjam"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="location in locations"
                                            :key="location.id"
                                            :value="String(location.id)"
                                        >
                                            📍 {{ location.name }}
                                        </SelectItem>
                                        <SelectItem
                                            v-if="
                                                !locations ||
                                                locations.length === 0
                                            "
                                            value=""
                                            disabled
                                        >
                                            Tidak ada lokasi tersedia
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <div class="mt-1 text-xs text-blue-600">
                                    💡 Pilih lokasi dimana barang tersedia untuk
                                    dipinjam
                                </div>
                                <span
                                    v-if="loanForm.errors.location_id"
                                    class="text-sm text-red-500"
                                >
                                    {{ loanForm.errors.location_id }}
                                </span>
                                <!-- Debug info -->
                                <div
                                    v-if="locations && locations.length > 0"
                                    class="mt-1 text-xs text-gray-400"
                                >
                                    {{ locations.length }} lokasi tersedia
                                </div>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Lokasi Peminjam</label
                                >
                                <Select v-model="loanForm.borrower_location_id">
                                    <SelectTrigger>
                                        <SelectValue
                                            placeholder="Pilih lokasi dimana barang akan digunakan"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="location in locations"
                                            :key="location.id"
                                            :value="String(location.id)"
                                        >
                                            🏢 {{ location.name }}
                                        </SelectItem>
                                        <SelectItem
                                            v-if="
                                                !locations ||
                                                locations.length === 0
                                            "
                                            value=""
                                            disabled
                                        >
                                            Tidak ada lokasi tersedia
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <div class="mt-1 text-xs text-green-600">
                                    🏢 Lokasi dimana barang akan
                                    digunakan/ditempatkan
                                </div>
                                <span
                                    v-if="loanForm.errors.borrower_location_id"
                                    class="text-sm text-red-500"
                                >
                                    {{ loanForm.errors.borrower_location_id }}
                                </span>
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Jumlah</label
                                >
                                <Input
                                    v-model.number="loanForm.quantity"
                                    type="number"
                                    min="1"
                                    placeholder="Masukkan jumlah"
                                    required
                                />
                                <span
                                    v-if="loanForm.errors.quantity"
                                    class="text-sm text-red-500"
                                >
                                    {{ loanForm.errors.quantity }}
                                </span>
                            </div>

                            <!-- <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Catatan (Opsional)</label
                                >
                                <Textarea
                                    v-model="loanForm.notes"
                                    placeholder="Catatan tambahan..."
                                    rows="3"
                                />
                                <span
                                    v-if="loanForm.errors.notes"
                                    class="text-sm text-red-500"
                                >
                                    {{ loanForm.errors.notes }}
                                </span>
                            </div> -->

                            <div class="flex gap-3 pt-4">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="flex-1"
                                    @click="isLoanSheetOpen = false"
                                >
                                    Batal
                                </Button>
                                <Button
                                    type="submit"
                                    :disabled="loanForm.processing"
                                    class="flex-1 bg-indigo-600 text-white hover:bg-indigo-700"
                                >
                                    Pinjam
                                </Button>
                            </div>
                        </form>
                    </SheetContent>
                </Sheet>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <Card>
                    <CardContent class="p-6">
                        <div class="flex items-center">
                            <Clock class="h-8 w-8 text-blue-600" />
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">
                                    Sedang Dipinjam
                                </p>
                                <p class="text-2xl font-bold text-gray-900">
                                    {{ stats?.active_loans || 0 }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="p-6">
                        <div class="flex items-center">
                            <ArrowLeftRight class="h-8 w-8 text-green-600" />
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">
                                    Peminjaman Hari Ini
                                </p>
                                <p class="text-2xl font-bold text-gray-900">
                                    {{ stats?.total_loans_today || 0 }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="p-6">
                        <div class="flex items-center">
                            <CheckCircle class="h-8 w-8 text-purple-600" />
                            <div class="ml-4">
                                <p class="text-sm font-medium text-gray-600">
                                    Pengembalian Hari Ini
                                </p>
                                <p class="text-2xl font-bold text-gray-900">
                                    {{ stats?.total_returns_today || 0 }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Content -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <CardTitle>Daftar Peminjaman</CardTitle>
                        <div class="flex items-center gap-2">
                            <QrScanButton
                                @scanned="handleQrScanned"
                                class="border-indigo-200 text-indigo-600 hover:bg-indigo-50"
                            />
                            <div class="relative w-64">
                                <Search
                                    class="absolute top-2.5 left-2.5 h-4 w-4 text-gray-400"
                                />
                                <Input
                                    v-model="search"
                                    placeholder="Cari barang atau peminjam..."
                                    class="pl-9"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <Tabs
                        :value="selectedStatus || 'all'"
                        @update:value="
                            (value: string) => {
                                selectedStatus = value === 'all' ? '' : value;
                            }
                        "
                    >
                        <TabsList class="grid w-full grid-cols-3">
                            <TabsTrigger value="all">Semua</TabsTrigger>
                            <TabsTrigger value="active"
                                >Sedang Dipinjam</TabsTrigger
                            >
                            <TabsTrigger value="inactive"
                                >Sudah Dikembalikan</TabsTrigger
                            >
                        </TabsList>
                    </Tabs>
                </CardHeader>

                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>#</TableHead>
                                <TableHead>Barang</TableHead>
                                <TableHead>Peminjam</TableHead>
                                <TableHead>Lokasi Barang</TableHead>
                                <TableHead>Lokasi Peminjam</TableHead>
                                <TableHead>Jumlah</TableHead>
                                <TableHead>Tanggal Pinjam</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead class="text-right">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="(loan, index) in loans?.data"
                                :key="loan.id"
                            >
                                <TableCell>{{ index + 1 }}</TableCell>
                                <TableCell>
                                    <div>
                                        <div class="font-medium">
                                            {{ loan.product?.name || 'N/A' }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ loan.product?.sku || 'N/A' }} •
                                            {{
                                                loan.product?.brand?.name ||
                                                'N/A'
                                            }}
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div>
                                        <div class="font-medium">
                                            {{ loan.borrower?.name || 'N/A' }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ loan.borrower?.npp || 'N/A' }} •
                                            {{
                                                loan.borrower?.division || 'N/A'
                                            }}
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>{{
                                    loan.location?.name || 'N/A'
                                }}</TableCell>
                                <TableCell>{{
                                    (loan as any).borrower_location?.name ||
                                    'N/A'
                                }}</TableCell>
                                <TableCell>
                                    <Badge variant="outline"
                                        >{{ loan.quantity || 0 }} pcs</Badge
                                    >
                                </TableCell>
                                <TableCell>{{
                                    loan.loan_date
                                        ? formatDate(loan.loan_date)
                                        : 'N/A'
                                }}</TableCell>
                                <TableCell>
                                    <div class="space-y-1">
                                        <Badge
                                            :variant="
                                                getStatusBadge(
                                                    loan.status || 'inactive',
                                                )
                                            "
                                        >
                                            {{
                                                getStatusLabel(
                                                    loan.status || 'inactive',
                                                )
                                            }}
                                        </Badge>
                                        <div
                                            v-if="loan.return_date"
                                            class="text-xs text-gray-500"
                                        >
                                            Kembali:
                                            {{ formatDate(loan.return_date) }}
                                        </div>
                                        <div
                                            v-if="
                                                loan.status === 'inactive' &&
                                                loan.condition !== 'baik'
                                            "
                                        >
                                            <Badge
                                                :variant="
                                                    getConditionBadge(
                                                        loan.condition ||
                                                            'baik',
                                                    )
                                                "
                                                class="text-xs"
                                            >
                                                {{
                                                    getConditionLabel(
                                                        loan.condition ||
                                                            'baik',
                                                    )
                                                }}
                                            </Badge>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <Button
                                            v-if="loan.status === 'active'"
                                            variant="outline"
                                            size="sm"
                                            @click="openReturnSheet(loan)"
                                        >
                                            Kembalikan
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-red-600 hover:bg-red-50 hover:text-red-700"
                                            @click="deleteLoan(loan.id)"
                                            title="Delete loan record"
                                        >
                                            <Trash2 class="mr-1 h-4 w-4" />
                                            Delete
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>

                            <TableRow v-if="!loans?.data?.length">
                                <TableCell colspan="9" class="h-32 text-center">
                                    <div
                                        class="flex flex-col items-center space-y-2"
                                    >
                                        <Package
                                            class="h-8 w-8 text-gray-400"
                                        />
                                        <p class="text-gray-500">
                                            Tidak ada data peminjaman
                                        </p>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>

                    <div v-if="loans?.current_page" class="mt-4">
                        <Pagination :data="loans as any" />
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Return Sheet -->
        <Sheet v-model:open="isReturnSheetOpen">
            <SheetContent class="overflow-y-auto p-6 sm:max-w-lg">
                <SheetHeader class="pb-4">
                    <SheetTitle class="text-xl font-semibold text-green-700">
                        Kembalikan Barang
                    </SheetTitle>
                    <SheetDescription class="text-gray-600">
                        <div v-if="selectedLoan">
                            <p>
                                <strong>Barang:</strong>
                                {{ selectedLoan?.product?.name || 'N/A' }}
                            </p>
                            <p>
                                <strong>Peminjam:</strong>
                                {{ selectedLoan?.borrower?.name || 'N/A' }}
                            </p>
                            <p>
                                <strong>Jumlah:</strong>
                                {{ selectedLoan?.quantity || 0 }} pcs
                            </p>
                        </div>
                    </SheetDescription>
                </SheetHeader>

                <form @submit.prevent="submitReturn" class="space-y-4">
                    <div>
                        <label class="text-sm font-medium text-gray-700"
                            >Lokasi Pengembalian</label
                        >
                        <Select v-model="returnForm.location_id">
                            <SelectTrigger>
                                <SelectValue
                                    placeholder="Pilih lokasi pengembalian"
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
                            v-if="returnForm.errors.location_id"
                            class="text-sm text-red-500"
                        >
                            {{ returnForm.errors.location_id }}
                        </span>
                    </div>

                    <div>
                        <label class="text-sm font-medium text-gray-700"
                            >Kondisi Barang</label
                        >
                        <Select v-model="returnForm.condition">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih kondisi" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="baik">Baik</SelectItem>
                                <SelectItem value="rusak">Rusak</SelectItem>
                                <SelectItem value="maintenance"
                                    >Maintenance</SelectItem
                                >
                                <SelectItem value="hilang">Hilang</SelectItem>
                            </SelectContent>
                        </Select>
                        <span
                            v-if="returnForm.errors.condition"
                            class="text-sm text-red-500"
                        >
                            {{ returnForm.errors.condition }}
                        </span>
                    </div>

                    <div>
                        <label class="text-sm font-medium text-gray-700"
                            >Catatan (Opsional)</label
                        >
                        <Textarea
                            v-model="returnForm.notes"
                            placeholder="Catatan kondisi barang atau keterangan lainnya..."
                            rows="4"
                        />
                        <span
                            v-if="returnForm.errors.notes"
                            class="text-sm text-red-500"
                        >
                            {{ returnForm.errors.notes }}
                        </span>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            class="flex-1"
                            @click="isReturnSheetOpen = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            :disabled="returnForm.processing"
                            class="flex-1 bg-green-600 text-white hover:bg-green-700"
                        >
                            Kembalikan
                        </Button>
                    </div>
                </form>
            </SheetContent>
        </Sheet>
    </AppLayout>
</template>
