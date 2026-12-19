<script setup lang="ts">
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
import {
    Boxes,
    Edit2,
    FolderOpen,
    Package,
    Plus,
    Search,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

// Define Props
const props = defineProps<{
    categories: {
        data: Array<{
            id: number;
            code: string;
            name: string;
            type: 'asset' | 'consumable';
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
    };
}>();

// Get current user from Inertia page props
const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');

// Function to calculate row number
const getRowNumber = (index: number) => {
    return (
        (props.categories.current_page - 1) * props.categories.per_page +
        index +
        1
    );
};

// Search Handling
const search = ref(props.filters?.search || '');
watch(
    search,
    debounce((value) => {
        const params: Record<string, any> = {};
        if (value) {
            params['filter[search]'] = value;
        }
        router.get('/categories', params, {
            preserveState: true,
            replace: true,
        });
    }, 300),
);

// Form Handling
const form = useForm({
    id: null as number | null,
    name: '',
    code: '',
    type: 'asset',
});

const isEditing = ref(false);
const isSheetOpen = ref(false);

const openCreate = () => {
    form.reset();
    isEditing.value = false;
    isSheetOpen.value = true;
};

const openEdit = (category: any) => {
    form.id = category.id;
    form.name = category.name;
    form.code = category.code;
    form.type = category.type;
    isEditing.value = true;
    isSheetOpen.value = true;
};

const submit = () => {
    if (isEditing.value && form.id) {
        form.put(route('categories.update', { category: form.id }), {
            onSuccess: () => (isSheetOpen.value = false),
        });
    } else {
        form.post(route('categories.store'), {
            onSuccess: () => {
                isSheetOpen.value = false;
                form.reset();
            },
        });
    }
};

const deleteCategory = (id: number) => {
    if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
        router.delete(route('categories.destroy', { category: id }));
    }
};

const getTypeColor = (type: string) => {
    return type === 'asset'
        ? 'bg-amber-100 text-amber-800 border-amber-200'
        : 'bg-green-100 text-green-800 border-green-200';
};

const breadcrumbs = [
    {
        title: 'Categories',
        href: '/categories',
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
                        Kategori
                    </h1>
                    <p class="text-sm text-gray-500">
                        Atur produk berdasarkan jenis: Aset atau Barang Habis
                        Pakai.
                    </p>
                </div>

                <Sheet v-model:open="isSheetOpen">
                    <SheetTrigger as-child>
                        <Button
                            @click="openCreate"
                            class="bg-indigo-600 text-white shadow-sm hover:bg-indigo-700"
                        >
                            <Plus class="mr-2 h-4 w-4" /> Tambah Kategori
                        </Button>
                    </SheetTrigger>
                    <SheetContent class="sm:max-w-md">
                        <SheetHeader>
                            <SheetTitle class="text-indigo-700">{{
                                isEditing ? 'Edit Category' : 'New Category'
                            }}</SheetTitle>
                            <SheetDescription>
                                Tetapkan kode unik dan jenis kategori untuk
                                mengelola inventaris Anda dengan lebih baik.
                            </SheetDescription>
                        </SheetHeader>

                        <form @submit.prevent="submit" class="grid gap-6 py-6">
                            <div class="space-y-2">
                                <label class="text-sm font-medium"
                                    >Kategori Kode</label
                                >
                                <div class="relative">
                                    <Boxes
                                        class="absolute top-2.5 left-3 h-4 w-4 text-gray-400"
                                    />
                                    <Input
                                        v-model="form.code"
                                        placeholder="e.g. ELE"
                                        maxlength="5"
                                        class="pl-9 font-mono tracking-wider uppercase"
                                        required
                                    />
                                </div>
                                <span
                                    v-if="form.errors.code"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.code }}</span
                                >
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium"
                                    >kategori nama</label
                                >
                                >
                                <Input
                                    v-model="form.name"
                                    placeholder="e.g. Electronics"
                                    required
                                />
                                <span
                                    v-if="form.errors.name"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.name }}</span
                                >
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Type</label>
                                <Select v-model="form.type">
                                    <SelectTrigger>
                                        <SelectValue
                                            placeholder="Select type"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="asset">
                                            <span
                                                class="flex items-center gap-2"
                                            >
                                                <Package
                                                    class="h-4 w-4 text-amber-500"
                                                />
                                                Asset (Pinjam-Kembali)
                                            </span>
                                        </SelectItem>
                                        <SelectItem value="consumable">
                                            <span
                                                class="flex items-center gap-2"
                                            >
                                                <FolderOpen
                                                    class="h-4 w-4 text-green-500"
                                                />
                                                Consumable (Habis Pakai)
                                            </span>
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <p class="text-xs text-gray-500">
                                    Asset adalah barang yang dapat dipinjam dan
                                    dikembalikan, sedangkan Barang Habis Pakai
                                    adalah barang yang digunakan sekali pakai.
                                </p>
                                <span
                                    v-if="form.errors.type"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.type }}</span
                                >
                            </div>

                            <div class="mt-4 flex gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="flex-1"
                                    @click="isSheetOpen = false"
                                    >Cancel</Button
                                >
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex-1 bg-indigo-600 hover:bg-indigo-700"
                                >
                                    {{
                                        isEditing
                                            ? 'Save Changes'
                                            : 'Create Category'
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
                    <div class="flex items-center justify-between">
                        <CardTitle class="text-lg font-medium"
                            >Category List</CardTitle
                        >
                        <div class="relative w-full max-w-xs">
                            <Search
                                class="absolute top-2.5 left-2.5 h-4 w-4 text-gray-400"
                            />
                            <Input
                                v-model="search"
                                type="search"
                                placeholder="Search..."
                                class="bg-gray-50 pl-9 focus:bg-white"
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
                                    <TableHead class="w-[100px]"
                                        >Kode</TableHead
                                    >
                                    <TableHead>Nama</TableHead>
                                    <TableHead>Tipe</TableHead>
                                    <TableHead class="text-right"
                                        >Aksi</TableHead
                                    >
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(cat, index) in categories.data"
                                    :key="cat.id"
                                    class="hover:bg-gray-50/50"
                                >
                                    <TableCell
                                        class="text-center font-mono text-sm text-gray-500"
                                    >
                                        {{ getRowNumber(index) }}
                                    </TableCell>
                                    <TableCell>
                                        <Badge
                                            variant="secondary"
                                            class="border-indigo-100 bg-indigo-50 font-mono text-indigo-700"
                                        >
                                            {{ cat.code }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell
                                        class="font-medium text-gray-700"
                                        >{{ cat.name }}</TableCell
                                    >
                                    <TableCell>
                                        <Badge
                                            :class="getTypeColor(cat.type)"
                                            variant="outline"
                                        >
                                            {{ cat.type.toUpperCase() }}
                                        </Badge>
                                    </TableCell>
                                    <TableCell class="text-right">
                                        <div class="flex justify-end gap-2">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 hover:bg-indigo-50 hover:text-indigo-600"
                                                @click="openEdit(cat)"
                                            >
                                                <Edit2 class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                v-if="isAdmin"
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-gray-400 hover:bg-red-50 hover:text-red-600"
                                                @click="deleteCategory(cat.id)"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="categories.data.length === 0">
                                    <TableCell
                                        colspan="5"
                                        class="h-64 text-center"
                                    >
                                        <div
                                            class="flex flex-col items-center justify-center space-y-3"
                                        >
                                            <div
                                                class="rounded-full bg-gray-100 p-3"
                                            >
                                                <Boxes
                                                    class="h-8 w-8 text-gray-400"
                                                />
                                            </div>
                                            <div class="space-y-1">
                                                <h3
                                                    class="font-semibold text-gray-900"
                                                >
                                                    Kategori Tidak Ditemukan
                                                </h3>
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    Buat kategori baru untuk
                                                    mengelola inventaris Anda.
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
                        <Pagination :data="categories" />
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
