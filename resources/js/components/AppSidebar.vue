<script setup lang="ts">
// import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

// 1. Import 'route' untuk helper umum, dan 'dashboard' untuk fungsi spesifik
import { route } from '@/utils/route';

import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Boxes,
    History,
    LayoutGrid,
    MapPin,
    Package,
    Tag,
    User,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

// Get current user from Inertia page props
const page = usePage();
const user = computed(() => page.props.auth?.user);

// 2. Gunakan helper route('nama.route') agar konsisten
const mainNavItems = computed((): NavItem[] => {
    const baseItems: NavItem[] = [
        {
            title: 'Dasbor',
            href: '/dashboard',
            icon: LayoutGrid,
        },
        {
            title: 'Barang',
            href: '/products',
            icon: Package,
        },
        {
            title: 'Merek',
            href: '/brands',
            icon: Tag,
        },
        {
            title: 'Kategori',
            href: '/categories',
            icon: Boxes,
        },
        {
            title: 'Lokasi',
            href: '/locations',
            icon: MapPin,
        },
        {
            title: 'Data Peminjam',
            href: '/borrowers',
            icon: Users,
        },
        {
            title: 'Peminjaman',
            href: '/loans',
            icon: ArrowLeftRight,
        },
    ];

    // Add Staff menu only for admins
    if (user.value?.role === 'admin') {
        baseItems.push({
            title: 'Staf',
            href: '/staff',
            icon: User,
        });
    }

    // Add Audit Trail for all authenticated users
    baseItems.push({
        title: 'Laporan',
        href: '/reports/mutations',
        icon: History,
    });

    return baseItems;
});
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="inset"
        class="glass-sidebar border-r-0"
    >
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="hover:bg-blue-50/50"
                    >
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
