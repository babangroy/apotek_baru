<script setup lang="ts">
import { Input } from '@/components/ui/input';
import PaginationComponent from '@/components/ui/pagination/PaginationComponent.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Search, X } from 'lucide-vue-next';
import { onMounted, ref, watch } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Barang',
        href: '',
    },
    {
        title: 'Stok Barang',
        href: '/stokbarang',
    },
];

//Props
const props = defineProps<{
    filters: {
        search_barang?: string;
        search_batch?: string;
    };
    stokBarang: {
        data: Array<{
            id: number;
            nama_barang: string;
            kode_barang: string;
            satuan_1: string | null;
            jumlah_1: number;
            jumlah_2: number | null;
            jumlah_3: number | null;
            satuan_2: string | null;
            satuan_3: string | null;
        }>;
        current_page: number;
        per_page: number;
        total: number;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    batchBarang: {
        data: Array<{
            id: number;
            nama_barang: string;
            kode_barang: string;
            satuan_1: string | null;
            jumlah_1: number;
            jumlah_2: number | null;
            jumlah_3: number | null;
            satuan_2: string | null;
            satuan_3: string | null;
            no_batch: string;
            expired: string;
            produsen: string | null;
        }>;
        current_page: number;
        per_page: number;
        total: number;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
}>();

//Data Tabs
const activeTab = ref<'barang' | 'batch'>(route().params.tab || 'barang');
onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const tabParam = params.get('tab');
    if (tabParam === 'batch' || tabParam === 'barang') {
        activeTab.value = tabParam;
    }
});

//Untuk format angkanyeeeee
function formatStok(value: number | string) {
    const numberValue = typeof value === 'string' ? parseFloat(value) : value;
    if (isNaN(numberValue)) return '-';

    const isDecimal = numberValue % 1 !== 0;

    return numberValue.toLocaleString('id-ID', {
        minimumFractionDigits: isDecimal ? 2 : 0,
        maximumFractionDigits: 2,
        useGrouping: true,
    });
}

//Cari
const searchBarang = ref(props.filters.search_barang || '');
const searchBatch = ref(props.filters.search_batch || '');

// Manual debounce
function debounce(fn: (...args: any[]) => void, delay = 300) {
    let timeout: ReturnType<typeof setTimeout>;
    return (...args: any[]) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => fn(...args), delay);
    };
}

// Fungsi update search tab "barang"
const updateSearchBarang = debounce((val: string) => {
    router.get(
        route('stokbarang.index'),
        {
            search_barang: val,
            search_batch: searchBatch.value,
            tab: 'barang',
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}, 500);

// Fungsi update search tab "batch"
const updateSearchBatch = debounce((val: string) => {
    router.get(
        route('stokbarang.index'),
        {
            search_barang: searchBarang.value,
            search_batch: val,
            tab: 'batch',
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}, 500);

// Trigger watch
watch(searchBarang, (val) => updateSearchBarang(val));
watch(searchBatch, (val) => updateSearchBatch(val));
function clearSearchBarang() {
    searchBarang.value = '';
    updateSearchBarang('');
}
function clearSearchBatch() {
    searchBatch.value = '';
    updateSearchBatch('');
}

//Format Tanggal
function formatTanggal(tanggal: string): string {
    const date = new Date(tanggal);
    if (isNaN(date.getTime())) return '-';
    const options: Intl.DateTimeFormatOptions = {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    };
    return date.toLocaleDateString('id-ID', options); // Output: "16 Jul 2025"
}

//Warna untuk barang exp
function getExpiredClass(expiredDate: string): string {
    const now = new Date();
    const expired = new Date(expiredDate);
    const diffTime = expired.getTime() - now.getTime();
    const diffDays = diffTime / (1000 * 60 * 60 * 24);

    if (diffDays < 0) {
        return 'text-gray-400 line-through'; // sudah expired
    } else if (diffDays < 60) {
        return 'text-red-600 font-bold'; // kurang dari 2 bulan
    } else if (diffDays < 180) {
        return 'text-yellow-500 font-semibold'; // kurang dari 6 bulan
    }
    return ''; // normal
}
</script>

<template>
    <Head title="Stok Barang" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Tabs v-model="activeTab" default-value="barang" class="w-full">
                <div class="flex justify-center">
                    <TabsList class="w-80">
                        <TabsTrigger value="barang" class="cursor-pointer">Total Stok</TabsTrigger>
                        <TabsTrigger value="batch" class="cursor-pointer">Stok Per Batch</TabsTrigger>
                    </TabsList>
                </div>

                <TabsContent value="barang">
                    <div class="flex flex-col gap-2 py-3 md:flex-row md:items-center md:justify-between">
                        <h1 class="text-xl font-bold">Total Stok Barang</h1>
                        <div class="relative w-full md:w-70">
                            <Input v-model="searchBarang" type="text" placeholder="Cari Barang" class="w-full px-10 py-2 shadow-md" />
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <button
                                v-if="searchBarang"
                                @click="clearSearchBarang"
                                type="button"
                                class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-400">
                                    <TableHead class="text-md text-center font-bold text-black"> No. </TableHead>
                                    <TableHead class="text-md font-bold text-black">Kode Barang</TableHead>
                                    <TableHead class="text-md font-bold text-black">Nama Barang</TableHead>
                                    <TableHead class="text-md font-bold text-black">Stok(Level 1)</TableHead>
                                    <TableHead class="text-md font-bold text-black">Stok(Level 2)</TableHead>
                                    <TableHead class="text-md font-bold text-black">Stok(Level 3)</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(barang, index) in props.stokBarang.data"
                                    :key="barang.id"
                                    class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                                >
                                    <TableCell class="text-center">
                                        {{ (props.stokBarang.current_page - 1) * props.stokBarang.per_page + index + 1 }}
                                    </TableCell>
                                    <TableCell>{{ barang.kode_barang }}</TableCell>
                                    <TableCell>{{ barang.nama_barang }}</TableCell>
                                    <TableCell> {{ formatStok(barang.jumlah_1) }} {{ barang.satuan_1 ?? '' }} </TableCell>
                                    <TableCell> {{ formatStok(barang.jumlah_2 ?? '') }} {{ barang.satuan_2 ?? '' }} </TableCell>
                                    <TableCell> {{ formatStok(barang.jumlah_3 ?? '') }} {{ barang.satuan_3 ?? '' }} </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <div class="relative flex flex-col-reverse items-start gap-1 pt-4 md:flex-row md:items-center md:justify-between">
                        <p class="text-sm whitespace-nowrap text-muted-foreground">{{ stokBarang.data.length }} dari {{ stokBarang.total }} data</p>
                        <div class="self-center md:absolute md:left-1/2 md:-translate-x-1/2">
                            <PaginationComponent
                                :total="stokBarang.total"
                                :per-page="stokBarang.per_page"
                                :current-page="stokBarang.current_page"
                                page-name="page_barang"
                                :query="{
                                    tab: 'barang',
                                    search_barang: searchBarang,
                                    search_batch: searchBatch,
                                    page_batch: batchBarang.current_page,
                                }"
                            />
                        </div>
                    </div>
                </TabsContent>
                <TabsContent value="batch">
                    <div class="flex flex-col gap-2 py-3 md:flex-row md:items-center md:justify-between">
                        <h1 class="text-xl font-bold">Stok Barang Per Batch</h1>
                        <div class="relative w-full md:w-70">
                            <Input v-model="searchBatch" type="text" placeholder="Cari Barang/Batch" class="w-full px-10 py-2 shadow-md" />
                            <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <button
                                v-if="searchBatch"
                                @click="clearSearchBatch"
                                type="button"
                                class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-400">
                                    <TableHead class="text-md text-center font-bold text-black"> No. </TableHead>
                                    <TableHead class="text-md font-bold text-black">Kode</TableHead>
                                    <TableHead class="text-md font-bold text-black">Nama</TableHead>
                                    <TableHead class="text-md font-bold text-black">Batch</TableHead>
                                    <TableHead class="text-md font-bold text-black">Exp</TableHead>
                                    <TableHead class="text-md font-bold text-black">Produsen</TableHead>
                                    <TableHead class="text-md font-bold text-black">Stok(Level 1)</TableHead>
                                    <TableHead class="text-md font-bold text-black">Stok(Level 2)</TableHead>
                                    <TableHead class="text-md font-bold text-black">Stok(Level 3)</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(batch, index) in props.batchBarang.data"
                                    :key="batch.id"
                                    class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                                    :class="getExpiredClass(batch.expired ?? '-')"
                                >
                                    <TableCell class="text-center">
                                        {{ (props.batchBarang.current_page - 1) * props.batchBarang.per_page + index + 1 }}
                                    </TableCell>
                                    <TableCell>{{ batch.kode_barang }}</TableCell>
                                    <TableCell>{{ batch.nama_barang }}</TableCell>
                                    <TableCell>{{ batch.no_batch }}</TableCell>
                                    <TableCell>{{ formatTanggal(batch.expired ?? '-') }}</TableCell>
                                    <TableCell>{{ batch.produsen }}</TableCell>
                                    <TableCell> {{ formatStok(batch.jumlah_1) }} {{ batch.satuan_1 ?? '' }} </TableCell>
                                    <TableCell> {{ formatStok(batch.jumlah_2 ?? '') }} {{ batch.satuan_2 ?? '' }} </TableCell>
                                    <TableCell> {{ formatStok(batch.jumlah_3 ?? '') }} {{ batch.satuan_3 ?? '' }} </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <div class="relative flex flex-col-reverse items-start gap-1 pt-4 md:flex-row md:items-center md:justify-between">
                        <p class="text-sm whitespace-nowrap text-muted-foreground">
                            {{ props.batchBarang.data.length }} dari {{ props.batchBarang.total }} data
                        </p>
                        <div class="self-center md:absolute md:left-1/2 md:-translate-x-1/2">
                            <PaginationComponent
                                :total="batchBarang.total"
                                :per-page="batchBarang.per_page"
                                :current-page="batchBarang.current_page"
                                page-name="page_batch"
                                :query="{
                                    tab: 'batch',
                                    search_barang: searchBarang,
                                    search_batch: searchBatch,
                                    page_barang: stokBarang.current_page,
                                }"
                            />
                        </div>
                    </div>
                </TabsContent>
            </Tabs>
        </div>
    </AppLayout>
</template>
