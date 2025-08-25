<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps<{
    items: NavItem[];
    isSidebarOpen: boolean;
}>();

const page = usePage();

// State: menyimpan toggle manual (false semua default)
const openGroups = reactive<Record<string, boolean>>(Object.fromEntries(props.items.map((item) => [item.title, false])));

// Toggle manual saat klik parent
const toggleGroup = (title: string) => {
    openGroups[title] = !openGroups[title];
};

// Fungsi untuk cek apakah route aktif
const isActive = (href?: string): boolean => {
    return href ? page.url.startsWith(href) : false;
};

// Fungsi cek apakah ada child aktif
const isChildActive = (item: NavItem): boolean => {
    return item.children?.some((child) => isActive(child.href)) ?? false;
};

// Fungsi final: apakah group terbuka?
const isGroupOpen = (item: NavItem): boolean => {
    return (openGroups[item.title] || isChildActive(item)) && props.isSidebarOpen;
};
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel>Menu</SidebarGroupLabel>
        <SidebarMenu>
            <template v-for="item in items" :key="item.title">
                <!-- Menu tanpa children -->
                <SidebarMenuItem v-if="!item.children">
                    <SidebarMenuButton as-child :is-active="isActive(item.href)" :tooltip="item.title">
                        <!-- V-IF LANGSUNG DI LINK -->
                        <Link v-if="item.href" :href="item.href" class="flex w-full items-center gap-2">
                            <component :is="item.icon" v-if="item.icon" class="h-4 w-4" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>

                <!-- Menu dengan children -->
                <SidebarMenuItem v-else>
                    <!-- Parent -->
                    <SidebarMenuButton as-child :tooltip="item.title" @click="toggleGroup(item.title)">
                        <div class="flex w-full cursor-pointer items-center justify-between select-none">
                            <div class="flex items-center gap-2">
                                <component :is="item.icon" v-if="item.icon" class="h-4 w-4" />
                                <span>{{ item.title }}</span>
                            </div>
                            <ChevronRight class="h-4 w-4 transition-transform" :class="{ 'rotate-90': isGroupOpen(item) }" />
                        </div>
                    </SidebarMenuButton>

                    <!-- Submenu -->
                    <Transition name="submenu">
                        <div v-show="isGroupOpen(item)" class="mt-1 ml-6 space-y-1 overflow-hidden ps-3">
                            <SidebarMenuItem v-for="child in item.children" :key="child.title">
                                <SidebarMenuButton as-child :is-active="isActive(child.href)" :tooltip="child.title">
                                    <Link :href="child.href" class="flex items-center gap-2">
                                        <component :is="child.icon" v-if="child.icon" class="h-4 w-4" />
                                        <span>{{ child.title }}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </div>
                    </Transition>
                </SidebarMenuItem>
            </template>
        </SidebarMenu>
    </SidebarGroup>
</template>

<style scoped>
.submenu-enter-active,
.submenu-leave-active {
    transition:
        max-height 300ms ease,
        opacity 300ms ease;
}
.submenu-enter-from,
.submenu-leave-to {
    max-height: 0;
    opacity: 0;
}
.submenu-enter-to,
.submenu-leave-from {
    max-height: 500px;
    opacity: 1;
}
</style>
