<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PaginationComponent from '@/components/ui/pagination/PaginationComponent.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { CircleDollarSign, Search, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Barang',
        href: '',
    },
    {
        title: 'Harga Barang',
        href: '/harga',
    },
];

//Terima Props
const props = defineProps<{
    filters: {
        search?: string;
    };
    batch: {
        data: Array<{
            id: number;
            no_batch: string;
            harga1Beli: number;
            harga1Jual: number;
            harga2Jual: number;
            harga3Jual: number | null;
            barang: {
                id: number;
                nama: string;
                kode_barang: string;
                konversi: {
                    satuan_1: string | null;
                    satuan_1_id: number | null;
                    satuan_2: string | null;
                    satuan_2_id: number | null;
                    satuan_3: string | null;
                    satuan_3_id: number | null;
                    jumlah_2: number | null;
                    jumlah_3: number | null;
                };
            };
        }>;
        current_page: number;
        per_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>();

//Toast
const page = usePage();
watch(
    () =>
        page.props.flash as {
            message?: string;
            type?: 'success' | 'error' | 'info' | 'warning';
        },
    (flash) => {
        if (flash?.message) {
            toast[flash.type ?? 'info'](flash.message);
        }
    },
    { immediate: true },
);

//Cari
function debounce(fn: (...args: any[]) => void, delay = 300) {
    let timeout: ReturnType<typeof setTimeout>;

    return (...args: any[]) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => fn(...args), delay);
    };
}

const search = ref(props.filters.search ?? '');
const updateSearch = debounce((val: string) => {
    router.get(
        route('harga.index'),
        {
            search: val,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}, 300);

watch(search, (val) => {
    updateSearch(val);
});

//Hilangkan Auto Focus
function handleOpenAutoFocus(event: Event) {
    event.preventDefault();

    requestAnimationFrame(() => {
        const el = document.activeElement as HTMLElement | null;
        if (el && el.closest('[aria-hidden="true"]')) {
            el.blur();
        }
    });
}

//Form Tmbah
const form = useForm<{
    barang_id: string;
    batch_id: string;
    harga1: string;
    harga2: number | string;
    harga3: number | string;
}>({
    barang_id: '',
    batch_id: '',
    harga1: '',
    harga2: '',
    harga3: '',
});

//Dialog Tambah
const add = ref(false);
const selectedKodeBarang = ref<string>();
const selectedBarang = ref<{ id: number; nama: string } | null>(null);
const selectedSat1 = ref<string>();
const selectedSat2 = ref<string>();
const selectedSat3 = ref<string>();
const selectedItem = ref<any>(null);
const itemKonversi = ref<{ jumlah_2: number; jumlah_3: number | null }>({
    jumlah_2: 1,
    jumlah_3: null,
});
const autoHitung = ref(false); // penanda apakah harus ikut harga1

watch(
    () => form.harga1,
    (newVal) => {
        if (!autoHitung.value) return; // kalau tidak mode auto, langsung keluar

        const harga1 = Number(newVal) || 0;
        form.harga2 = harga1 * (itemKonversi.value.jumlah_2 ?? 1);
        form.harga3 = harga1 * (itemKonversi.value.jumlah_2 ?? 1) * (itemKonversi.value.jumlah_3 ?? 1);
    },
);

function openAdd(item: any) {
    add.value = true;
    console.log(item);
    selectedItem.value = item;

    form.barang_id = item.barang.id;
    form.batch_id = item.id;
    form.harga1 = item.harga1Jual ?? item.harga1Beli ?? 0;

    itemKonversi.value = {
        jumlah_2: item.barang.konversi.jumlah_2 ?? 1,
        jumlah_3: item.barang.konversi.jumlah_3 ?? 1,
    };

    const belumAdaDiHargaBarangs = item.harga1Jual === null && item.harga2Jual === null && item.harga3Jual === null;

    autoHitung.value = belumAdaDiHargaBarangs;

    if (belumAdaDiHargaBarangs) {
        form.harga2 = Number(form.harga1) * (itemKonversi.value.jumlah_2 ?? 1);
        form.harga3 = Number(form.harga1) * (itemKonversi.value.jumlah_2 ?? 1) * (itemKonversi.value.jumlah_3 ?? 1);
    } else {
        form.harga2 = Number(item.harga2Jual ?? 0);
        form.harga3 = Number(item.harga3Jual ?? 0);
    }

    selectedBarang.value = item.barang.nama;
    selectedKodeBarang.value = item.barang.kode_barang;
    selectedSat1.value = item.barang.konversi.satuan_1;
    selectedSat2.value = item.barang.konversi.satuan_2;
    selectedSat3.value = item.barang.konversi.satuan_3;
}

function resetAdd() {
    form.barang_id = '';
    form.batch_id = '';
    form.harga1 = '';
    form.harga2 = '';
    form.harga3 = '';
    selectedBarang.value = null;
    selectedKodeBarang.value = '';
    selectedSat1.value = '';
    selectedSat2.value = '';
    selectedSat3.value = '';
    form.clearErrors();
}

//Simpan
function handleSubmit() {
    form.transform((data) => ({
        ...data,
        current_page: props.batch.current_page,
        search: search.value,
    })).post(route('harga.store'), {
        onSuccess: () => {
            add.value = false;
            resetAdd();
        },
    });
}

//Untuk format angkanyeeeee
function formatAngka(value: number | string) {
    const numberValue = typeof value === 'string' ? parseFloat(value) : value;
    if (isNaN(numberValue)) return '-';
    const isDecimal = numberValue % 1 !== 0;
    return numberValue.toLocaleString('id-ID', {
        minimumFractionDigits: isDecimal ? 2 : 0,
        maximumFractionDigits: 2,
        useGrouping: true,
    });
}

//Disable Simpan
const isDisabled = computed(() => {
    const modal = Number(selectedItem.value?.harga1Beli ?? 0);
    const jumlah2 = Number(itemKonversi.value?.jumlah_2 ?? 1);
    const jumlah3 = Number(itemKonversi.value?.jumlah_3 ?? 1);

    // Validasi harga1
    if (Number(form.harga1) <= modal) {
        return true;
    }

    // Validasi harga2 kalau ada satuan 2
    if (selectedSat2.value && Number(form.harga2) <= modal * jumlah2) {
        return true;
    }

    // Validasi harga3 kalau ada satuan 3
    if (selectedSat3.value && Number(form.harga3) <= modal * jumlah2 * jumlah3) {
        return true;
    }

    return false;
});
</script>

<template>
    <Head title="Harga Barang" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                <h1 class="text-xl font-bold">Harga Barang</h1>
                <div class="relative w-full md:w-70">
                    <Input v-model="search" type="text" placeholder="Cari Barang/No. Batch" class="w-full px-10 py-2 shadow-md" />
                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <button
                        v-if="search"
                        @click="search = ''"
                        type="button"
                        class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <div class="overflow rounded-lg border border-gray-200 bg-white shadow-sm">
                <Table>
                    <TableHeader>
                        <TableRow class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-400">
                            <TableHead class="text-md text-center font-bold text-black"> No. </TableHead>
                            <TableHead class="text-md font-bold text-black">No. Batch</TableHead>
                            <TableHead class="text-md font-bold text-black">Kode Barang</TableHead>
                            <TableHead class="text-md font-bold text-black">Nama Barang</TableHead>
                            <TableHead class="text-md font-bold text-black">Satuan lv 1</TableHead>
                            <TableHead class="text-md font-bold text-black">Harga lv 1</TableHead>
                            <TableHead class="text-md font-bold text-black">Satuan lv 2</TableHead>
                            <TableHead class="text-md font-bold text-black">Harga lv 2</TableHead>
                            <TableHead class="text-md font-bold text-black">Satuan lv 3</TableHead>
                            <TableHead class="text-md font-bold text-black">Harga lv 3</TableHead>
                            <TableHead class="text-md font-bold text-black">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="(item, index) in batch.data"
                            :key="item.id"
                            class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                        >
                            <TableCell class="text-center">{{ (batch.current_page - 1) * batch.per_page + index + 1 }}</TableCell>
                            <TableCell>{{ item.no_batch }}</TableCell>
                            <TableCell>{{ item.barang.kode_barang }}</TableCell>
                            <TableCell>{{ item.barang.nama }}</TableCell>
                            <TableCell>{{ item.barang.konversi?.satuan_1 ?? '-' }}</TableCell>
                            <TableCell>
                                <template v-if="item.harga1Jual != null">
                                    {{ formatAngka(item.harga1Jual) }}
                                </template>
                                <template v-else>
                                    <span class="justify-center rounded-xl bg-red-500 px-3 py-1 text-sm text-white">Belum</span>
                                </template>
                            </TableCell>

                            <TableCell>{{ item.barang.konversi.satuan_2 ?? '-' }}</TableCell>
                            <TableCell>
                                <template v-if="!item.barang.konversi.jumlah_2">
                                    <span>-</span>
                                </template>
                                <template v-else-if="item.harga2Jual != null">
                                    {{ formatAngka(item.harga2Jual) }}
                                </template>
                                <template v-else>
                                    <span class="justify-center rounded-xl bg-red-500 px-3 py-1 text-sm text-white"> Belum </span>
                                </template>
                            </TableCell>

                            <TableCell>{{ item.barang.konversi.satuan_3 ?? '-' }}</TableCell>
                            <TableCell
                                ><template v-if="!item.barang.konversi.jumlah_3">
                                    <span>-</span>
                                </template>
                                <template v-else-if="item.harga3Jual != null">
                                    {{ formatAngka(item.harga3Jual) }}
                                </template>
                                <template v-else>
                                    <span class="justify-center rounded-xl bg-red-500 px-3 py-1 text-sm text-white"> Belum </span>
                                </template></TableCell
                            >
                            <TableCell class="flex items-center">
                                <button
                                    @click="openAdd(item)"
                                    class="inline-flex cursor-pointer items-center rounded-lg bg-emerald-500 p-1 text-white shadow hover:bg-emerald-600"
                                >
                                    <CircleDollarSign class="h-6 w-6" />
                                </button>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
            <div class="relative flex flex-col-reverse items-start gap-1 pt-4 md:flex-row md:items-center md:justify-between">
                <p class="text-sm whitespace-nowrap text-muted-foreground">{{ batch.data.length }} dari {{ batch.total }} data</p>
                <div class="self-center md:absolute md:left-1/2 md:-translate-x-1/2">
                    <PaginationComponent :links="batch.links" :total="batch.total" :per-page="batch.per_page" :current-page="batch.current_page" />
                </div>
            </div>
            <!-- Dialog form Tambah -->
            <Dialog v-model:open="add">
                <DialogContent
                    class="max-h-[90vh] overflow-y-auto sm:max-w-[450px] md:max-w-[750px]"
                    @openAutoFocus="handleOpenAutoFocus"
                    @interact-outside.prevent
                    @escape-key-down.prevent
                >
                    <DialogHeader>
                        <DialogTitle>Buat Harga</DialogTitle>
                        <DialogDescription v-if="autoHitung">
                            <span class="font-bold text-red-600">Harga yang tertera adalah harga Modal.</span> Harga jual harus lebih tinggi dari
                            modal agar dapat di <span class="font-bold text-red-600">SIMPAN.</span>
                        </DialogDescription>
                        <DialogDescription v-else>
                            Harga jual harus lebih tinggi dari modal agar dapat di
                            <span class="font-bold text-red-600">SIMPAN</span>.
                        </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="handleSubmit">
                        <div class="grid grid-cols-1 gap-2 py-3 md:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <Label for="kode">Kode Barang</Label>
                                <input
                                    id="kode"
                                    :value="selectedKodeBarang"
                                    autocomplete="off"
                                    readonly
                                    class="flex h-9 w-full min-w-0 rounded-lg border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:border-gray-400 dark:bg-gray-800 dark:aria-invalid:ring-destructive/40"
                                />
                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="nama">Nama Barang</Label>
                                <input
                                    id="nama"
                                    autocomplete="off"
                                    :value="selectedBarang"
                                    readonly
                                    class="flex h-9 w-full min-w-0 rounded-lg border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:border-gray-400 dark:bg-gray-800 dark:aria-invalid:ring-destructive/40"
                                />
                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="sat1">Satuan lv 1</Label>
                                <input
                                    id="sat1"
                                    autocomplete="off"
                                    :value="selectedSat1"
                                    readonly
                                    class="flex h-9 w-full min-w-0 rounded-lg border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:border-gray-400 dark:bg-gray-800 dark:aria-invalid:ring-destructive/40"
                                />
                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="har1">Harga lv 1</Label>
                                <Input id="har1" autocomplete="off" v-model="form.harga1" />

                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                            <div v-if="selectedSat2" class="flex flex-col gap-2">
                                <Label for="sat2">Satuan lv 2</Label>
                                <input
                                    id="sat2"
                                    autocomplete="off"
                                    :value="selectedSat2"
                                    readonly
                                    class="flex h-9 w-full min-w-0 rounded-lg border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:border-gray-400 dark:bg-gray-800 dark:aria-invalid:ring-destructive/40"
                                />
                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                            <div v-if="selectedSat2" class="flex flex-col gap-2">
                                <Label for="har2">Harga lv 2</Label>
                                <Input id="har2" autocomplete="off" v-model="form.harga2" />
                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                            <div v-if="selectedSat3" class="flex flex-col gap-2">
                                <Label for="sat3">Satuan lv 3</Label>
                                <input
                                    id="sat3"
                                    autocomplete="off"
                                    :value="selectedSat3"
                                    readonly
                                    class="flex h-9 w-full min-w-0 rounded-lg border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm dark:border-gray-400 dark:bg-gray-800 dark:aria-invalid:ring-destructive/40"
                                />
                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                            <div v-if="selectedSat3" class="flex flex-col gap-2">
                                <Label for="har3">Harga lv 3</Label>
                                <Input id="har3" autocomplete="off" v-model="form.harga3" />
                                <!-- <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div> -->
                            </div>
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button type="button" class="cursor-pointer bg-red-700 hover:bg-red-800" :disabled="form.processing"> Batal </Button>
                            </DialogClose>
                            <Button type="submit" class="cursor-pointer bg-indigo-600 hover:bg-indigo-700" :disabled="isDisabled || form.processing"
                                >Simpan</Button
                            >
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            <!-- Akhir Form Dialog Tambah -->
        </div>
    </AppLayout>
</template>
