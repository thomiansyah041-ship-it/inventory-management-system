<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination } from '@/components/ui/pagination';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import route from '@/utils/route';
import { router } from '@inertiajs/vue3';
import { format } from 'date-fns';
import { debounce } from 'lodash';
import {
    ArrowDownLeft,
    ArrowUpRight,
    History,
    Search,
    Download,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    mutations: {
        data: Array<{
            id: number;
            type: 'in' | 'out';
            quantity: number;
            receiver?: string;
            note?: string;
            created_at: string;
            product_name: string;
            product_sku: string;
            location_name: string;
            product_condition: string;
            user_name: string;
        }>;
        links: any[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    filters?: {
        search?: string;
        type?: string;
        date_from?: string;
        date_to?: string;
    };
}>();

// Function to calculate row number
const getRowNumber = (index: number) => {
    return (
        (props.mutations.current_page - 1) * props.mutations.per_page +
        index +
        1
    );
};

// Filter states
const search = ref(props.filters?.search || '');
const selectedType = ref(props.filters?.type || '');
const dateFrom = ref(props.filters?.date_from || '');
const dateTo = ref(props.filters?.date_to || '');

// Computed for active filters count
const activeFiltersCount = computed(() => {
    let count = 0;
    if (search.value) count++;
    if (selectedType.value) count++;
    if (dateFrom.value) count++;
    if (dateTo.value) count++;
    return count;
});

// Debounced search function
const performSearch = debounce(() => {
    const filters: any = {};

    if (search.value) {
        filters['filter[products.name]'] = search.value;
    }
    if (selectedType.value) {
        filters['filter[type]'] = selectedType.value;
    }
    if (dateFrom.value) {
        filters['filter[date_from]'] = dateFrom.value;
    }
    if (dateTo.value) {
        filters['filter[date_to]'] = dateTo.value;
    }

    console.log('Filters being sent:', filters); // Debug log

    router.get(route('reports.mutations'), filters, {
        preserveState: true,
        replace: true,
    });
}, 300);

// Watch for changes
watch([search, selectedType, dateFrom, dateTo], performSearch);

const exportExcel = () => {
    const filters: any = {};
    if (search.value) filters['filter[search]'] = search.value;
    if (selectedType.value) filters['filter[type]'] = selectedType.value;
    if (dateFrom.value) filters['filter[date_from]'] = dateFrom.value;
    if (dateTo.value) filters['filter[date_to]'] = dateTo.value;

    const queryString = new URLSearchParams(filters).toString();
    window.location.href = `${route('reports.mutations.export')}?${queryString}`;
};

// Clear all filters
const clearFilters = () => {
    search.value = '';
    selectedType.value = '';
    dateFrom.value = '';
    dateTo.value = '';
};

const formatDate = (dateString: string) => {
    return format(new Date(dateString), 'dd MMM yyyy HH:mm');
};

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
            return condition ? condition.charAt(0).toUpperCase() + condition.slice(1) : '-';
    }
};

const breadcrumbs = [
    {
        title: 'Reports',
        href: '#',
    },
    {
        title: 'Mutations',
        href: '/reports/mutations',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <div
                class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">
                        Stock Mutations
                    </h1>
                    <p class="text-sm text-gray-500">
                        History of all stock movements (In/Out).
                    </p>
                </div>

                <!-- Summary Stats -->
                <div class="flex gap-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600">
                            {{
                                mutations.data.filter((m) => m.type === 'in')
                                    .length
                            }}
                        </div>
                        <div class="text-xs text-gray-500">Stock In</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-orange-600">
                            {{
                                mutations.data.filter((m) => m.type === 'out')
                                    .length
                            }}
                        </div>
                        <div class="text-xs text-gray-500">Stock Out</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-900">
                            {{ mutations.total }}
                        </div>
                        <div class="text-xs text-gray-500">Total Records</div>
                    </div>
                </div>
            </div>

            <Card class="border-gray-200 shadow-sm">
                <CardHeader class="pb-3">
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-lg font-medium">
                            Mutation Log
                            <span
                                v-if="activeFiltersCount > 0"
                                class="ml-2 text-sm font-normal text-gray-500"
                            >
                                ({{ activeFiltersCount }} filter{{
                                    activeFiltersCount > 1 ? 's' : ''
                                }}
                                active)
                            </span>
                        </CardTitle>
                        <div class="flex items-center gap-2">
                            <Button
                                v-if="activeFiltersCount > 0"
                                variant="outline"
                                size="sm"
                                @click="clearFilters"
                                class="text-gray-600"
                            >
                                <X class="mr-1 h-3 w-3" />
                                Clear Filters
                            </Button>
                             <Button
                                variant="outline"
                                size="sm"
                                @click="exportExcel"
                                class="text-green-600 border-green-200 hover:bg-green-50"
                            >
                                <Download class="mr-1 h-3 w-3" />
                                Export CSV
                            </Button>
                        </div>
                    </div>

                    <!-- Filters Section -->
                    <div class="grid gap-4 pt-4 md:grid-cols-4">
                        <!-- Search Filter -->
                        <div class="space-y-2">
                            <Label for="search" class="text-sm font-medium"
                                >Search Product</Label
                            >
                            <div class="relative">
                                <Search
                                    class="absolute top-2.5 left-2.5 h-4 w-4 text-gray-400"
                                />
                                <Input
                                    id="search"
                                    v-model="search"
                                    type="search"
                                    placeholder="Filter by product..."
                                    class="bg-gray-50 pl-9 focus:bg-white"
                                />
                            </div>
                        </div>

                        <!-- Type Filter -->
                        <div class="space-y-2">
                            <Label for="type" class="text-sm font-medium"
                                >Type</Label
                            >
                            <select
                                id="type"
                                v-model="selectedType"
                                class="flex h-10 w-full rounded-md border border-input bg-gray-50 px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus:bg-white focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">All Types</option>
                                <option value="in">Stock In</option>
                                <option value="out">Stock Out</option>
                            </select>
                        </div>

                        <!-- Date From Filter -->
                        <div class="space-y-2">
                            <Label for="date-from" class="text-sm font-medium"
                                >From Date</Label
                            >
                            <Input
                                id="date-from"
                                v-model="dateFrom"
                                type="date"
                                class="bg-gray-50 focus:bg-white"
                            />
                        </div>

                        <!-- Date To Filter -->
                        <div class="space-y-2">
                            <Label for="date-to" class="text-sm font-medium"
                                >To Date</Label
                            >
                            <Input
                                id="date-to"
                                v-model="dateTo"
                                type="date"
                                class="bg-gray-50 focus:bg-white"
                            />
                        </div>
                    </div>
                </CardHeader>
                <CardContent>
                    <div
                        class="overflow-hidden rounded-md border border-gray-100"
                    >
                        <Table>
                            <TableHeader class="bg-gray-50">
                                <TableRow>
                                    <TableHead class="w-[60px]">#</TableHead>
                                    <TableHead class="w-[150px]">Date</TableHead>
                                    <TableHead class="w-[100px]">Type</TableHead>
                                    <TableHead>Product</TableHead>
                                    <TableHead>Location</TableHead>
                                    <TableHead>Condition</TableHead>
                                    <TableHead class="text-right">Qty</TableHead>
                                    <TableHead>User / Receiver</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(log, index) in mutations.data"
                                    :key="log.id"
                                    class="hover:bg-gray-50/50"
                                >
                                    <TableCell
                                        class="text-center font-mono text-sm text-gray-500"
                                    >
                                        {{ getRowNumber(index) }}
                                    </TableCell>
                                    <TableCell
                                        class="font-mono text-xs text-gray-500"
                                    >
                                        {{ formatDate(log.created_at) }}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            :variant="
                                                log.type === 'in'
                                                    ? 'default'
                                                    : 'destructive'
                                            "
                                            :class="
                                                log.type === 'in'
                                                    ? 'bg-green-100 text-green-800 hover:bg-green-200'
                                                    : 'bg-orange-100 text-orange-800 hover:bg-orange-200'
                                            "
                                        >
                                            <component
                                                :is="
                                                    log.type === 'in'
                                                        ? ArrowDownLeft
                                                        : ArrowUpRight
                                                "
                                                class="mr-1 h-3 w-3"
                                            />
                                            {{ log.type.toUpperCase() }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>
                                        <div class="font-medium text-gray-900">
                                            {{ log.product_name }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ log.product_sku }}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <div class="text-sm text-gray-700">
                                            {{ log.location_name }}
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            :variant="getConditionVariant(log.product_condition)"
                                            class="text-xs"
                                        >
                                            {{ getConditionLabel(log.product_condition) }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell
                                        class="text-right font-mono font-bold"
                                    >
                                        {{ log.type === 'in' ? '+' : '-'
                                        }}{{ log.quantity }}
                                    </TableCell>
                                    <TableCell>
                                        <div class="text-sm text-gray-900">
                                            by {{ log.user_name }}
                                        </div>
                                        <div
                                            v-if="log.receiver"
                                            class="text-xs text-gray-500"
                                        >
                                            to {{ log.receiver }}
                                        </div>
                                        <div
                                            v-if="log.note"
                                            class="text-xs text-gray-400 italic"
                                        >
                                            "{{ log.note }}"
                                        </div>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="mutations.data.length === 0">
                                    <TableCell
                                        colspan="7"
                                        class="h-64 text-center"
                                    >
                                        <div
                                            class="flex flex-col items-center justify-center space-y-3"
                                        >
                                            <div
                                                class="rounded-full bg-gray-100 p-3"
                                            >
                                                <History
                                                    class="h-8 w-8 text-gray-400"
                                                />
                                            </div>
                                            <div class="space-y-1">
                                                <h3
                                                    class="font-semibold text-gray-900"
                                                >
                                                    No activity yet
                                                </h3>
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    Stock movements will appear
                                                    here.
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
                        <Pagination :data="mutations" />
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
