<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowDownLeft,
    ArrowRight,
    ArrowUpRight,
    Layers,
    MapPin,
    Package,
} from 'lucide-vue-next';

defineProps<{
    lowStockProducts: Array<any>;
    recentMutations: Array<any>;
    stats: {
        total_products: number;
        total_stock_value: number;
        locations_count: number;
    };
}>();

const breadcrumbs = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Stats Grid -->
            <div class="grid gap-4 md:grid-cols-3">
                <Card class="glass-card hover-lift">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle class="gradient-text text-sm font-medium"
                            >Total Products</CardTitle
                        >
                        <Package class="h-4 w-4 text-blue-600" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-gray-900">
                            {{ stats.total_products }}
                        </div>
                        <p class="text-xs text-gray-600">Registered SKUs</p>
                    </CardContent>
                </Card>
                <Card class="glass-card hover-lift">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle class="gradient-text text-sm font-medium"
                            >Total Items Stock</CardTitle
                        >
                        <Layers class="h-4 w-4 text-blue-600" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-gray-900">
                            {{ stats.total_stock_value }}
                        </div>
                        <p class="text-xs text-gray-600">
                            Units across all locations
                        </p>
                    </CardContent>
                </Card>
                <Card class="glass-card hover-lift">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle class="gradient-text text-sm font-medium"
                            >Active Locations</CardTitle
                        >
                        <MapPin class="h-4 w-4 text-blue-600" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold text-gray-900">
                            {{ stats.locations_count }}
                        </div>
                        <p class="text-xs text-gray-600">Warehouses & Racks</p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-7">
                <!-- Recent Activity -->
                <Card class="glass-card col-span-4">
                    <CardHeader>
                        <CardTitle class="gradient-text"
                            >Recent Activity</CardTitle
                        >
                        <CardDescription
                            >Latest stock movements.</CardDescription
                        >
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-4">
                            <div
                                v-for="log in recentMutations"
                                :key="log.id"
                                class="flex items-center justify-between border-b border-blue-100/50 pb-2 last:border-0 last:pb-0"
                            >
                                <div class="flex items-center gap-4">
                                    <div
                                        :class="`rounded-full p-2 ${log.type === 'in' ? 'bg-green-100/80' : 'bg-orange-100/80'}`"
                                    >
                                        <component
                                            :is="
                                                log.type === 'in'
                                                    ? ArrowDownLeft
                                                    : ArrowUpRight
                                            "
                                            :class="`h-4 w-4 ${log.type === 'in' ? 'text-green-600' : 'text-orange-600'}`"
                                        />
                                    </div>
                                    <div>
                                        <p
                                            class="text-sm font-medium text-gray-900"
                                        >
                                            {{ log.product_name }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{ log.user }} • {{ log.time }}
                                        </p>
                                    </div>
                                </div>
                                <div
                                    :class="`text-sm font-bold ${log.type === 'in' ? 'text-green-600' : 'text-orange-600'}`"
                                >
                                    {{ log.type === 'in' ? '+' : '-'
                                    }}{{ log.quantity }}
                                </div>
                            </div>
                            <div
                                v-if="recentMutations.length === 0"
                                class="py-4 text-center text-sm text-gray-500"
                            >
                                No recent activity.
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Low Stock Alert -->
                <Card class="glass-card col-span-3">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2">
                            <AlertTriangle class="h-5 w-5 text-red-500" />
                            <span class="gradient-text">Low Stock Alerts</span>
                        </CardTitle>
                        <CardDescription
                            >Products below minimum stock.</CardDescription
                        >
                    </CardHeader>
                    <CardContent>
                        <div class="space-y-4">
                            <div
                                v-for="product in lowStockProducts"
                                :key="product.id"
                                class="flex items-center justify-between border-b border-blue-100/50 pb-2 last:border-0 last:pb-0"
                            >
                                <div>
                                    <p
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        {{ product.name }}
                                    </p>
                                    <p class="font-mono text-xs text-gray-500">
                                        {{ product.sku }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <Badge
                                        variant="destructive"
                                        class="text-xs"
                                    >
                                        {{ product.current_stock }} /
                                        {{ product.min_stock }}
                                    </Badge>
                                </div>
                            </div>
                            <div
                                v-if="lowStockProducts.length === 0"
                                class="py-4 text-center text-sm text-gray-500"
                            >
                                All stock levels are healthy.
                            </div>
                        </div>
                        <div class="mt-4 border-t border-blue-100/50 pt-4">
                            <Button
                                variant="outline"
                                class="glass w-full text-xs hover:bg-blue-50/50"
                                as-child
                            >
                                <Link href="/products"
                                    >Manage Inventory
                                    <ArrowRight class="ml-2 h-3 w-3"
                                /></Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
