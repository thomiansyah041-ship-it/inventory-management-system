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
import { router, useForm } from '@inertiajs/vue3';
import { debounce } from 'lodash';
import {
    Edit2,
    Eye,
    EyeOff,
    Key,
    Plus,
    Search,
    Shield,
    ShieldCheck,
    Trash2,
    User,
    Users,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';

// Define Props
const props = defineProps<{
    staff: {
        data: Array<{
            id: number;
            name: string;
            email: string;
            role: 'admin' | 'staff';
            is_active: boolean;
            created_at: string;
            email_verified_at: string | null;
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
        role?: string;
        status?: string;
    };
    stats: {
        total_staff: number;
        active_staff: number;
        admin_count: number;
    };
}>();

// Function to calculate row number
const getRowNumber = (index: number) => {
    return (props.staff.current_page - 1) * props.staff.per_page + index + 1;
};

// Search and Filter Handling
const search = ref(props.filters?.search || '');
const selectedRole = ref(props.filters?.role || '');
const selectedStatus = ref(props.filters?.status || '');

// Apply filters function
const applyFilters = () => {
    const params: Record<string, any> = {};

    if (search.value) {
        params['filter[search]'] = search.value;
    }
    if (selectedRole.value) {
        params['filter[role]'] = selectedRole.value;
    }
    if (selectedStatus.value) {
        params['filter[status]'] = selectedStatus.value;
    }

    router.get('/staff', params, { preserveState: true, replace: true });
};

// Clear filters function
const clearFilters = () => {
    search.value = '';
    selectedRole.value = '';
    selectedStatus.value = '';
    applyFilters();
};

// Watch search with debounce
watch(
    search,
    debounce(() => {
        applyFilters();
    }, 300),
);

// Watch filters immediately
watch([selectedRole, selectedStatus], () => {
    applyFilters();
});

// Form Handling
const form = useForm({
    id: null as number | null,
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'staff',
    is_active: true,
});

const isEditing = ref(false);
const isSheetOpen = ref(false);
const showPassword = ref(false);
const showPasswordConfirm = ref(false);

const openCreate = () => {
    form.reset();
    form.role = 'staff';
    form.is_active = true;
    isEditing.value = false;
    isSheetOpen.value = true;
    showPassword.value = false;
    showPasswordConfirm.value = false;
};

const openEdit = (staff: any) => {
    form.id = staff.id;
    form.name = staff.name;
    form.email = staff.email;
    form.password = '';
    form.password_confirmation = '';
    form.role = staff.role;
    form.is_active = staff.is_active;
    isEditing.value = true;
    isSheetOpen.value = true;
    showPassword.value = false;
    showPasswordConfirm.value = false;
};

const submit = () => {
    if (isEditing.value && form.id) {
        form.put(route('staff.update', { staff: form.id }), {
            onSuccess: () => (isSheetOpen.value = false),
        });
    } else {
        form.post(route('staff.store'), {
            onSuccess: () => {
                isSheetOpen.value = false;
                form.reset();
            },
        });
    }
};

const deleteStaff = (id: number, name: string) => {
    if (
        confirm(
            `Are you sure you want to delete ${name}? This action cannot be undone.`,
        )
    ) {
        router.delete(route('staff.destroy', { staff: id }));
    }
};

const resetPassword = (id: number, name: string) => {
    if (
        confirm(
            `Are you sure you want to reset password for ${name}? A new password will be generated.`,
        )
    ) {
        router.post(route('staff.reset-password', { staff: id }));
    }
};

const toggleStatus = (id: number, name: string, currentStatus: boolean) => {
    const action = currentStatus ? 'deactivate' : 'activate';
    if (confirm(`Are you sure you want to ${action} ${name}?`)) {
        router.post(route('staff.toggle-status', { staff: id }));
    }
};

const getRoleBadgeColor = (role: string) => {
    return role === 'admin'
        ? 'bg-purple-100 text-purple-800 border-purple-200'
        : 'bg-blue-100 text-blue-800 border-blue-200';
};

const getStatusBadgeColor = (isActive: boolean) => {
    return isActive
        ? 'bg-green-100 text-green-800 border-green-200'
        : 'bg-red-100 text-red-800 border-red-200';
};

const breadcrumbs = [
    {
        title: 'Staff Management',
        href: '/staff',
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
                        Staff Management
                    </h1>
                    <p class="text-sm text-gray-500">
                        Manage staff accounts, roles, and permissions.
                    </p>
                </div>

                <Sheet v-model:open="isSheetOpen">
                    <SheetTrigger as-child>
                        <Button
                            @click="openCreate"
                            class="bg-indigo-600 text-white shadow-sm hover:bg-indigo-700"
                        >
                            <Plus class="mr-2 h-4 w-4" /> Add Staff
                        </Button>
                    </SheetTrigger>
                    <SheetContent class="overflow-y-auto p-6 sm:max-w-lg">
                        <SheetHeader class="pb-4">
                            <SheetTitle
                                class="text-xl font-semibold text-indigo-700"
                                >{{
                                    isEditing ? 'Edit Staff' : 'New Staff'
                                }}</SheetTitle
                            >
                            <SheetDescription class="text-gray-600">
                                {{
                                    isEditing
                                        ? 'Update staff member details and permissions.'
                                        : 'Create a new staff account with secure credentials.'
                                }}
                            </SheetDescription>
                        </SheetHeader>

                        <form @submit.prevent="submit" class="grid gap-6 py-2">
                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700"
                                    >Full Name</label
                                >
                                <Input
                                    v-model="form.name"
                                    placeholder="e.g. John Doe"
                                    class="border-white/30 bg-white/50 backdrop-blur-sm"
                                    required
                                />
                                <span
                                    v-if="form.errors.name"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.name }}</span
                                >
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium text-gray-700"
                                    >Email Address</label
                                >
                                <Input
                                    v-model="form.email"
                                    type="email"
                                    placeholder="john@company.com"
                                    class="border-white/30 bg-white/50 backdrop-blur-sm"
                                    required
                                />
                                <span
                                    v-if="form.errors.email"
                                    class="text-sm text-red-500"
                                    >{{ form.errors.email }}</span
                                >
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >{{
                                            isEditing
                                                ? 'New Password (Optional)'
                                                : 'Password'
                                        }}</label
                                    >
                                    <div class="relative">
                                        <Input
                                            v-model="form.password"
                                            :type="
                                                showPassword
                                                    ? 'text'
                                                    : 'password'
                                            "
                                            :placeholder="
                                                isEditing
                                                    ? 'Leave blank to keep current'
                                                    : 'Min 8 characters'
                                            "
                                            class="border-white/30 bg-white/50 pr-10 backdrop-blur-sm"
                                            :required="!isEditing"
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="absolute top-0 right-0 h-full px-3 hover:bg-transparent"
                                            @click="
                                                showPassword = !showPassword
                                            "
                                        >
                                            <Eye
                                                v-if="!showPassword"
                                                class="h-4 w-4 text-gray-400"
                                            />
                                            <EyeOff
                                                v-else
                                                class="h-4 w-4 text-gray-400"
                                            />
                                        </Button>
                                    </div>
                                    <span
                                        v-if="form.errors.password"
                                        class="text-sm text-red-500"
                                        >{{ form.errors.password }}</span
                                    >
                                </div>

                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Confirm Password</label
                                    >
                                    <div class="relative">
                                        <Input
                                            v-model="form.password_confirmation"
                                            :type="
                                                showPasswordConfirm
                                                    ? 'text'
                                                    : 'password'
                                            "
                                            placeholder="Confirm password"
                                            class="border-white/30 bg-white/50 pr-10 backdrop-blur-sm"
                                            :required="
                                                !isEditing || form.password
                                            "
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="absolute top-0 right-0 h-full px-3 hover:bg-transparent"
                                            @click="
                                                showPasswordConfirm =
                                                    !showPasswordConfirm
                                            "
                                        >
                                            <Eye
                                                v-if="!showPasswordConfirm"
                                                class="h-4 w-4 text-gray-400"
                                            />
                                            <EyeOff
                                                v-else
                                                class="h-4 w-4 text-gray-400"
                                            />
                                        </Button>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Role</label
                                    >
                                    <Select v-model="form.role">
                                        <SelectTrigger
                                            class="border-white/30 bg-white/50 backdrop-blur-sm"
                                        >
                                            <SelectValue
                                                placeholder="Select role"
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="staff">
                                                <span
                                                    class="flex items-center gap-2"
                                                >
                                                    <User
                                                        class="h-4 w-4 text-blue-500"
                                                    />
                                                    Staff
                                                </span>
                                            </SelectItem>
                                            <SelectItem value="admin">
                                                <span
                                                    class="flex items-center gap-2"
                                                >
                                                    <ShieldCheck
                                                        class="h-4 w-4 text-purple-500"
                                                    />
                                                    Admin
                                                </span>
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <span
                                        v-if="form.errors.role"
                                        class="text-sm text-red-500"
                                        >{{ form.errors.role }}</span
                                    >
                                </div>

                                <div class="space-y-2">
                                    <label
                                        class="text-sm font-medium text-gray-700"
                                        >Status</label
                                    >
                                    <Select
                                        :model-value="
                                            form.is_active ? 'true' : 'false'
                                        "
                                        @update:model-value="
                                            (value) =>
                                                (form.is_active =
                                                    value === 'true')
                                        "
                                    >
                                        <SelectTrigger
                                            class="border-white/30 bg-white/50 backdrop-blur-sm"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="true">
                                                Active
                                            </SelectItem>
                                            <SelectItem value="false">
                                                Inactive
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div class="mt-6 flex gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="flex-1 border-white/30 bg-white/50 backdrop-blur-sm hover:bg-white/70"
                                    @click="isSheetOpen = false"
                                    >Cancel</Button
                                >
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex-1 bg-indigo-600 text-white shadow-lg hover:bg-indigo-700"
                                >
                                    {{
                                        isEditing
                                            ? 'Update Staff'
                                            : 'Create Staff'
                                    }}
                                </Button>
                            </div>
                        </form>
                    </SheetContent>
                </Sheet>
            </div>

            <!-- Stats Cards -->
            <div class="grid gap-4 md:grid-cols-3">
                <Card>
                    <CardContent class="p-6">
                        <div class="flex items-center">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-600">
                                    Total Staff
                                </p>
                                <p class="text-2xl font-bold text-gray-900">
                                    {{ stats.total_staff }}
                                </p>
                            </div>
                            <Users class="h-8 w-8 text-blue-500" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="p-6">
                        <div class="flex items-center">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-600">
                                    Active Staff
                                </p>
                                <p class="text-2xl font-bold text-green-600">
                                    {{ stats.active_staff }}
                                </p>
                            </div>
                            <User class="h-8 w-8 text-green-500" />
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent class="p-6">
                        <div class="flex items-center">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-600">
                                    Administrators
                                </p>
                                <p class="text-2xl font-bold text-purple-600">
                                    {{ stats.admin_count }}
                                </p>
                            </div>
                            <Shield class="h-8 w-8 text-purple-500" />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Content -->
            <Card class="border-gray-200 shadow-sm">
                <CardHeader class="pb-3">
                    <div class="flex flex-col gap-4">
                        <div class="flex items-center justify-between">
                            <CardTitle class="text-lg font-medium"
                                >Staff Directory</CardTitle
                            >
                            <div class="relative w-full max-w-xs">
                                <Search
                                    class="absolute top-2.5 left-2.5 h-4 w-4 text-gray-400"
                                />
                                <Input
                                    v-model="search"
                                    type="search"
                                    placeholder="Search staff..."
                                    class="bg-gray-50 pl-9 focus:bg-white"
                                />
                            </div>
                        </div>

                        <!-- Filters -->
                        <div class="flex flex-wrap items-center gap-3">
                            <!-- Role Filter -->
                            <div class="min-w-[150px]">
                                <select
                                    v-model="selectedRole"
                                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none"
                                >
                                    <option value="">All Roles</option>
                                    <option value="admin">Admin</option>
                                    <option value="staff">Staff</option>
                                </select>
                            </div>

                            <!-- Status Filter -->
                            <div class="min-w-[150px]">
                                <select
                                    v-model="selectedStatus"
                                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm ring-offset-background focus:ring-2 focus:ring-ring focus:ring-offset-2 focus:outline-none"
                                >
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>

                            <!-- Clear Filters Button -->
                            <Button
                                v-if="selectedRole || selectedStatus || search"
                                variant="outline"
                                size="sm"
                                @click="clearFilters"
                                class="h-9"
                            >
                                Clear Filters
                            </Button>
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
                                    <TableHead>Name & Email</TableHead>
                                    <TableHead>Role</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Joined</TableHead>
                                    <TableHead class="text-right"
                                        >Actions</TableHead
                                    >
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(member, index) in staff.data"
                                    :key="member.id"
                                    class="hover:bg-gray-50/50"
                                >
                                    <TableCell
                                        class="text-center font-mono text-sm text-gray-500"
                                    >
                                        {{ getRowNumber(index) }}
                                    </TableCell>

                                    <TableCell>
                                        <div>
                                            <div
                                                class="font-medium text-gray-900"
                                            >
                                                {{ member.name }}
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                {{ member.email }}
                                            </div>
                                        </div>
                                    </TableCell>

                                    <TableCell>
                                        <Badge
                                            :class="
                                                getRoleBadgeColor(member.role)
                                            "
                                            variant="outline"
                                        >
                                            <ShieldCheck
                                                v-if="member.role === 'admin'"
                                                class="mr-1 h-3 w-3"
                                            />
                                            <User v-else class="mr-1 h-3 w-3" />
                                            {{ member.role.toUpperCase() }}
                                        </Badge>
                                    </TableCell>

                                    <TableCell>
                                        <Badge
                                            :class="
                                                getStatusBadgeColor(
                                                    member.is_active,
                                                )
                                            "
                                            variant="outline"
                                        >
                                            {{
                                                member.is_active
                                                    ? 'ACTIVE'
                                                    : 'INACTIVE'
                                            }}
                                        </Badge>
                                    </TableCell>

                                    <TableCell class="text-sm text-gray-500">
                                        {{
                                            new Date(
                                                member.created_at,
                                            ).toLocaleDateString()
                                        }}
                                    </TableCell>

                                    <TableCell class="text-right">
                                        <div class="flex justify-end gap-1">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-indigo-600 hover:bg-indigo-50"
                                                title="Edit Staff"
                                                @click="openEdit(member)"
                                            >
                                                <Edit2 class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-orange-600 hover:bg-orange-50"
                                                title="Reset Password"
                                                @click="
                                                    resetPassword(
                                                        member.id,
                                                        member.name,
                                                    )
                                                "
                                            >
                                                <Key class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                :class="
                                                    member.is_active
                                                        ? 'h-8 w-8 text-yellow-600 hover:bg-yellow-50'
                                                        : 'h-8 w-8 text-green-600 hover:bg-green-50'
                                                "
                                                :title="
                                                    member.is_active
                                                        ? 'Deactivate'
                                                        : 'Activate'
                                                "
                                                @click="
                                                    toggleStatus(
                                                        member.id,
                                                        member.name,
                                                        member.is_active,
                                                    )
                                                "
                                            >
                                                <EyeOff
                                                    v-if="member.is_active"
                                                    class="h-4 w-4"
                                                />
                                                <Eye v-else class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="h-8 w-8 text-red-600 hover:bg-red-50"
                                                title="Delete Staff"
                                                @click="
                                                    deleteStaff(
                                                        member.id,
                                                        member.name,
                                                    )
                                                "
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>

                                <TableRow v-if="staff.data.length === 0">
                                    <TableCell
                                        colspan="6"
                                        class="h-64 text-center"
                                    >
                                        <div
                                            class="flex flex-col items-center justify-center space-y-3"
                                        >
                                            <div
                                                class="rounded-full bg-gray-100 p-3"
                                            >
                                                <Users
                                                    class="h-8 w-8 text-gray-400"
                                                />
                                            </div>
                                            <div class="space-y-1">
                                                <h3
                                                    class="font-semibold text-gray-900"
                                                >
                                                    No staff found
                                                </h3>
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    Create staff accounts to
                                                    manage your team.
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
                        <Pagination :data="staff" />
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
