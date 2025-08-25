<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { Link } from '@inertiajs/vue3';
import { ref, type Ref } from 'vue';
import AppLogo from './AppLogo.vue';

import { type NavItem } from '@/types';
import {
    ArrowDownToLine,
    BaggageClaim,
    CircleDollarSign,
    Contact,
    DatabaseBackup,
    FolderCode,
    LayoutGrid,
    ListTodo,
    PackageOpen,
    PackageSearch,
    Replace,
    Settings,
    TrendingUpDown,
    Truck,
} from 'lucide-vue-next';

// Sidebar state
const isSidebarOpen: Ref<boolean> = ref(true);

// Event handler dari Sidebar
const handleSidebarToggle = (val: boolean) => {
    isSidebarOpen.value = val;
};

// Daftar navigasi utama
const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Master',
        icon: Settings,
        children: [
            {
                title: 'Barang',
                href: '/barang',
                icon: PackageOpen,
            },
            {
                title: 'Kategori',
                href: '/kategori',
                icon: TrendingUpDown,
            },
            {
                title: 'Satuan',
                href: '/satuan',
                icon: ListTodo,
            },
            {
                title: 'Konversi Satuan',
                href: '/konversi',
                icon: Replace,
            },
            {
                title: 'Produsen',
                href: '/produsen',
                icon: PackageSearch,
            },
            {
                title: 'Supplier',
                href: '/supplier',
                icon: Contact,
            },
        ],
    },
    {
        title: 'Barang',
        icon: DatabaseBackup,
        children: [
            {
                title: 'Stok Barang',
                href: '/stokbarang',
                icon: FolderCode,
            },
            {
                title: 'Stok Awal',
                href: '/stokawal',
                icon: ArrowDownToLine,
            },
            {
                title: 'Pembelian',
                href: '/pembelian',
                icon: Truck,
            },
            {
                title: 'Harga',
                href: '/harga',
                icon: CircleDollarSign,
            },
        ],
    },
    {
        title: 'Penjualan',
        href: '/penjualan',
        icon: BaggageClaim,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" @update:open="handleSidebarToggle">
        <!-- Logo / Brand -->
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <!-- Menu Utama -->
        <SidebarContent>
            <NavMain :items="mainNavItems" :is-sidebar-open="isSidebarOpen" />
        </SidebarContent>

        <!-- Footer -->
        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>

    <!-- Slot Konten -->
    <slot />
</template>
