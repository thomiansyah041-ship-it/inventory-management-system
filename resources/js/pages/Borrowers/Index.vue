<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Pagination } from '@/components/ui/pagination';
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
import { Edit2, Plus, Search, Trash2, Users } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

// Define Props
const props = withDefaults(
    defineProps<{
        borrowers?: {
            data: Array<{
                id: number;
                npp: string;
                name: string;
                division: string;
                phone?: string;
                created_at: string;
            }>;
            current_page?: number;
            last_page?: number;
            per_page?: number;
            total?: number;
        };
        divisions?: string[];
        filters?: {
            search?: string;
            division?: string;
        };
        stats?: {
            total_borrowers?: number;
            total_divisions?: number;
        };
    }>(),
    {
        borrowers: () => ({ data: [] }),
        divisions: () => [],
        filters: () => ({}),
        stats: () => ({}),
    },
);

// Get current user
const page = usePage();
const user = computed(() => page.props.auth?.user);
const isAdmin = computed(() => user.value?.role === 'admin');

// Search and Filter
const search = ref(props.filters?.search || '');
const selectedDivision = ref(props.filters?.division || '');

const applyFilters = () => {
    const params: Record<string, any> = {};
    if (search.value) params['filter[search]'] = search.value;
    if (selectedDivision.value)
        params['filter[division]'] = selectedDivision.value;
    router.get('/borrowers', params, { preserveState: true, replace: true });
};

const clearFilters = () => {
    search.value = '';
    selectedDivision.value = '';
    applyFilters();
};

watch(
    search,
    debounce(() => applyFilters(), 300),
);
watch([selectedDivision], () => applyFilters());

// Form handling
const form = useForm({
    id: null as number | null,
    npp: '',
    name: '',
    division: '',
    phone: '',
});

const isEditing = ref(false);
const isSheetOpen = ref(false);

const openCreate = () => {
    form.reset();
    isEditing.value = false;
    isSheetOpen.value = true;
};

const openEdit = (borrower: any) => {
    form.id = borrower.id;
    form.npp = borrower.npp;
    form.name = borrower.name;
    form.division = borrower.division;
    form.phone = borrower.phone || '';
    isEditing.value = true;
    isSheetOpen.value = true;
};

const submit = () => {
    if (isEditing.value && form.id) {
        form.put(route('borrowers.update', { borrower: form.id }), {
            onSuccess: () => (isSheetOpen.value = false),
        });
    } else {
        form.post(route('borrowers.store'), {
            onSuccess: () => {
                isSheetOpen.value = false;
                form.reset();
            },
        });
    }
};

const deleteBorrower = (id: number) => {
    if (confirm('Are you sure you want to delete this borrower?')) {
        router.delete(route('borrowers.destroy', { borrower: id }));
    }
};

const breadcrumbs = [{ title: 'Peminjam', href: '/borrowers' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Data Peminjam
                    </h1>
                    <p class="text-sm text-gray-500">
                        Kelola informasi peminjam
                    </p>
                </div>

                <Sheet v-model:open="isSheetOpen">
                    <SheetTrigger as-child>
                        <Button
                            @click="openCreate"
                            class="bg-indigo-600 text-white hover:bg-indigo-700"
                        >
                            <Plus class="mr-2 h-4 w-4" />
                            Tambah Peminjam
                        </Button>
                    </SheetTrigger>
                    <SheetContent class="overflow-y-auto p-6 sm:max-w-lg">
                        <SheetHeader class="pb-4">
                            <SheetTitle
                                class="text-xl font-semibold text-indigo-700"
                            >
                                {{
                                    isEditing
                                        ? 'Edit Peminjam'
                                        : 'Peminjam Baru'
                                }}
                            </SheetTitle>
                            <SheetDescription class="text-gray-600">
                                Tambahkan detail peminjam termasuk NPP, nama,
                                divisi, dan informasi kontak.
                            </SheetDescription>
                        </SheetHeader>

                        <form @submit.prevent="submit" class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >NPP</label
                                >
                                <Input
                                    v-model="form.npp"
                                    placeholder="e.g. 12345678"
                                    required
                                />
                                <span
                                    v-if="form.errors.npp"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.npp }}</span
                                >
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Nama Lengkap</label
                                >
                                <Input
                                    v-model="form.name"
                                    placeholder="e.g. John Doe"
                                    required
                                />
                                <span
                                    v-if="form.errors.name"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.name }}</span
                                >
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Division</label
                                >
                                <Input
                                    v-model="form.division"
                                    placeholder="e.g. IT Department"
                                    required
                                />
                                <span
                                    v-if="form.errors.division"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.division }}</span
                                >
                            </div>

                            <div>
                                <label class="text-sm font-medium text-gray-700"
                                    >Telepon (Opsional)</label
                                >
                                <Input
                                    v-model="form.phone"
                                    placeholder="e.g. +62 812 3456 7890"
                                />
                                <span
                                    v-if="form.errors.phone"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.phone }}</span
                                >
                            </div>

                            <div class="flex gap-3 pt-4">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="flex-1"
                                    @click="isSheetOpen = false"
                                >
                                   Bata
                                </Button>
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex-1 bg-indigo-600 text-white hover:bg-indigo-700"
                                >
                                    {{ isEditing ? 'Simpan' : 'Buat' }}
                                </Button>
                            </div>
                        </form>
                    </SheetContent>
                </Sheet>
            </div>

            <!-- Content -->
            <Card>
                <CardHeader>
                    <div class="flex items-center justify-between">
                        <CardTitle>Direktori Peminjam</CardTitle>
                        <div class="relative w-64">
                            <Search
                                class="absolute top-2.5 left-2.5 h-4 w-4 text-gray-400"
                            />
                            <Input
                                v-model="search"
                                placeholder="Cari peminjam..."
                                class="pl-9"
                            />
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="flex items-center gap-3">
                        <select
                            v-model="selectedDivision"
                            class="rounded border px-3 py-1 text-sm"
                        >
                            <option value="">Semua Divisi</option>
                            <option
                                v-for="division in divisions"
                                :key="division"
                                :value="division"
                            >
                                {{ division }}
                            </option>
                        </select>

                        <Button
                            v-if="selectedDivision || search"
                            variant="outline"
                            size="sm"
                            @click="clearFilters"
                        >
                            Hapus Filter
                        </Button>
                    </div>
                </CardHeader>

                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>#</TableHead>
                                <TableHead>NPP</TableHead>
                                <TableHead>Nama</TableHead>
                                <TableHead>Divisi</TableHead>
                                <TableHead>Telepon</TableHead>
                                <TableHead class="text-right">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="(borrower, index) in borrowers?.data"
                                :key="borrower.id"
                            >
                                <TableCell>{{ index + 1 }}</TableCell>
                                <TableCell>
                                    <Badge variant="outline">{{
                                        borrower.npp
                                    }}</Badge>
                                </TableCell>
                                <TableCell class="font-medium">{{
                                    borrower.name
                                }}</TableCell>
                                <TableCell>
                                    <Badge variant="secondary">{{
                                        borrower.division
                                    }}</Badge>
                                </TableCell>
                                <TableCell>{{
                                    borrower.phone || 'Tidak ada telepon'
                                }}</TableCell>
                                <TableCell class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            @click="openEdit(borrower)"
                                        >
                                            <Edit2 class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            v-if="isAdmin"
                                            variant="ghost"
                                            size="icon"
                                            @click="deleteBorrower(borrower.id)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>

                            <TableRow v-if="!borrowers?.data?.length">
                                <TableCell colspan="6" class="h-32 text-center">
                                    <div
                                        class="flex flex-col items-center space-y-2"
                                    >
                                        <Users class="h-8 w-8 text-gray-400" />
                                        <p class="text-gray-500">
                                            Tidak ada peminjam ditemukan
                                        </p>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>

                    <div v-if="borrowers?.current_page" class="mt-4">
                        <Pagination :data="borrowers as any" />
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
