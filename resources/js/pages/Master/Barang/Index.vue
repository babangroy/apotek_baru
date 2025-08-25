<script setup lang="ts">
import BarcodeScanner from '@/components/BarcodeScanner.vue';
import Button from '@/components/ui/button/Button.vue';
import Combobox2 from '@/components/ui/combobox/Combobox2.vue';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PaginationComponent from '@/components/ui/pagination/PaginationComponent.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { FilePlus, Pencil, ScanBarcode, Search, Trash, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Master',
        href: '',
    },
    {
        title: 'Barang',
        href: '/barang',
    },
];

//Untuk Static Dialog Tambah
const open = ref(false);

//Simpan
function handleSubmit() {
    form.transform((data) => ({
        ...data,
        current_page: props.table.current_page,
        search: search.value,
    })).post(route('barang.store'), {
        onSuccess: () => {
            open.value = false;
            form.reset();
            selectedKategori.value = null;
            selectedSatuan.value = null;
        },
    });
}

//Isi data table,Kombobox
const props = defineProps<{
    filters: {
        search?: string;
    };
    table: {
        data: Array<{
            id: number;
            kode_barang: string;
            nama: string;
            barcode: string;
            kategori: { id: number; nama: string } | null;
            dasar: { id: number; nama: string } | null;
        }>;
        current_page: number;
        per_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    kategorii: Array<{ id: number; nama: string }>;
    satuan: Array<{ id: number; nama: string }>;
}>();

//Deklarasi Data
const search = ref(props.filters.search ?? '');
const selectedKategori = ref<{ id: number; nama: string } | null>(null);
const selectedSatuan = ref<{ id: number; nama: string } | null>(null);

//Cari
function debounce(fn: (...args: any[]) => void, delay = 300) {
    let timeout: ReturnType<typeof setTimeout>;

    return (...args: any[]) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => fn(...args), delay);
    };
}

const updateSearch = debounce((val: string) => {
    router.get(
        route('barang.index'),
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

//Untuk reset form pas klik batal
function handleCancel() {
    form.reset();
    form.clearErrors();
    selectedKategori.value = null;
    selectedSatuan.value = null;
}

//Form Tambah
const form = useForm<{
    nama: string;
    barcode: string;
    kategori_id: number | null;
    satuan_dasar_id: number | null;
}>({
    nama: '',
    barcode: '',
    kategori_id: null,
    satuan_dasar_id: null,
});

// Sync form values with selected combobox values
watch(selectedKategori, (val) => {
    form.kategori_id = val?.id ?? null;
});

watch(selectedSatuan, (val) => {
    form.satuan_dasar_id = val?.id ?? null;
});

//Toast
const page = usePage();

watch(
    () => page.props.flash as { type?: 'success' | 'error' | 'info' | 'warning'; message?: string },
    (flash) => {
        if (flash.message) {
            const type = flash.type ?? 'info';
            if (['success', 'error', 'info', 'warning'].includes(type)) {
                toast[type](flash.message); // ini aman karena sudah divalidasi
            } else {
                toast.info(flash.message); // fallback kalau type tidak dikenali
            }
        }
    },
    { immediate: true },
);

//Edit
const editOpen = ref(false);

const editForm = useForm<{
    id: number | null;
    kode_barang: string;
    nama: string;
    barcode: string;
    kategori_id: number | null;
    satuan_dasar_id: number | null;
}>({
    id: null,
    kode_barang: '',
    nama: '',
    barcode: '',
    kategori_id: null,
    satuan_dasar_id: null,
});

const selectedEditKategori = ref<{ id: number; nama: string } | null>(null);
const selectedEditSatuan = ref<{ id: number; nama: string } | null>(null);

function openEdit(barang: any) {
    editOpen.value = true;

    editForm.id = barang.id;
    editForm.kode_barang = barang.kode_barang;
    editForm.nama = barang.nama;
    editForm.barcode = barang.barcode;
    editForm.kategori_id = barang.kategori?.id ?? null;
    editForm.satuan_dasar_id = barang.dasar?.id ?? null;

    selectedEditKategori.value = barang.kategori;
    selectedEditSatuan.value = barang.dasar;
}

function submitEdit() {
    editForm.kategori_id = selectedEditKategori.value?.id ?? null;
    editForm.satuan_dasar_id = selectedEditSatuan.value?.id ?? null;

    editForm
        .transform((data) => ({
            ...data,
            current_page: props.table.current_page,
            search: search.value,
        }))
        .put(route('barang.update', editForm.id), {
            onSuccess: () => {
                editOpen.value = false;
            },
        });
}

//Batal Edit
function closeEdit() {
    editForm.reset();
    editForm.clearErrors();
    selectedEditKategori.value = null;
    selectedEditSatuan.value = null;
}

// Hapus
const showDeleteDialog = ref(false);
const itemToDelete = ref<{ id: number; nama: string } | null>(null);
const proses = ref(false);

function confirmDelete(barang: { id: number; nama: string }) {
    itemToDelete.value = barang;
    showDeleteDialog.value = true;
}

function handleDelete() {
    if (!itemToDelete.value?.id) return;
    proses.value = true;

    router.delete(route('barang.destroy', itemToDelete.value.id), {
        data: { page: props.table.current_page, search: search.value },
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
        onError: () => {
            toast.error('Gagal menghapus barang');
        },
        onFinish: () => {
            proses.value = false;
        },
    });
}

function handleOpenAutoFocus(event: Event) {
    event.preventDefault();

    requestAnimationFrame(() => {
        const el = document.activeElement as HTMLElement | null;
        if (el && el.closest('[aria-hidden="true"]')) {
            el.blur();
        }
    });
}

//Barcode Scanner
const scannerOpen = ref(false);
const scannerEditOpen = ref(false);

const handleScanned = (barcode: string) => {
    form.barcode = barcode;
    scannerOpen.value = false;
};
const handleScannedEdit = (barcodeEdit: string) => {
    editForm.barcode = barcodeEdit;
    scannerEditOpen.value = false;
};
</script>

<template>
    <Head title="Barang" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex items-center justify-between p-3">
                <h1 class="text-xl font-bold">Data Barang</h1>
                <!-- Awal Form Dialog -->
                <Dialog v-model:open="open">
                    <DialogTrigger as-child>
                        <button
                            class="inline-flex cursor-pointer items-center rounded-xl bg-indigo-700 px-3 py-2 text-white hover:bg-indigo-600 dark:text-white"
                            @click="open = true"
                        >
                            <FilePlus class="me-1 h-5 w-5" />Tambah
                        </button>
                    </DialogTrigger>

                    <DialogContent class="sm:max-w-[450px]" @interact-outside.prevent @escape-key-down.prevent>
                        <DialogHeader>
                            <DialogTitle>Tambah Barang</DialogTitle>
                            <DialogDescription> Lengkapi semua kolom, lalu klik Simpan </DialogDescription>
                        </DialogHeader>

                        <form @submit.prevent="handleSubmit">
                            <div class="grid gap-4 py-3">
                                <div class="flex flex-col gap-2">
                                    <Label for="Nama">Nama Barang</Label>
                                    <Input id="Nama" autocomplete="off" v-model="form.nama" class="dark:border-gray-400 dark:bg-gray-800" />
                                    <div v-if="form.errors.nama" class="text-sm text-red-600 italic">{{ form.errors.nama }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="barcode">Barcode</Label>

                                    <div class="flex gap-2">
                                        <Input
                                            id="barcode"
                                            autocomplete="off"
                                            v-model="form.barcode"
                                            type="text"
                                            class="flex-1 dark:border-gray-400 dark:bg-gray-800"
                                        />
                                        <button
                                            @click.prevent="scannerOpen = true"
                                            class="block h-9 transform cursor-pointer rounded bg-yellow-500 px-2 text-white transition duration-200 hover:bg-yellow-600 md:hidden"
                                        >
                                            <ScanBarcode />
                                        </button>
                                    </div>

                                    <div v-if="form.errors.barcode" class="text-sm text-red-600 italic">
                                        {{ form.errors.barcode }}
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2">
                                    <Combobox2
                                        v-model="selectedKategori"
                                        :items="kategorii ?? []"
                                        displayKey="nama"
                                        label="Kategori"
                                        placeholder="Pilih kategori"
                                        input-id="kategori_id"
                                    />
                                    <div v-if="form.errors.kategori_id" class="text-sm text-red-600 italic">{{ form.errors.kategori_id }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Combobox2
                                        v-model="selectedSatuan"
                                        :items="satuan ?? []"
                                        displayKey="nama"
                                        label="Satuan Dasar (Terkecil)"
                                        placeholder="Pilih satuan"
                                        input-id="satu_id"
                                    />
                                    <div v-if="form.errors.satuan_dasar_id" class="text-sm text-red-600 italic">
                                        {{ form.errors.satuan_dasar_id }}
                                    </div>
                                </div>
                            </div>

                            <DialogFooter>
                                <DialogClose as-child>
                                    <Button
                                        type="button"
                                        :disabled="form.processing"
                                        class="cursor-pointer bg-red-700 hover:bg-red-800"
                                        @click.prevent="handleCancel"
                                    >
                                        Batal
                                    </Button>
                                </DialogClose>
                                <Button type="submit" :disabled="form.processing" class="cursor-pointer bg-indigo-700 hover:bg-indigo-600"
                                    >Simpan</Button
                                >
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
                <!-- Akhir Form Dialog -->
            </div>
            <div class="relative w-full md:w-70">
                <!-- Input untuk cari -->
                <Input v-model="search" type="text" id="search" placeholder="Cari Nama Barang" class="px-10 py-2 shadow-md" />
                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <button
                    v-if="search"
                    @click="search = ''"
                    type="button"
                    class="absolute top-1/2 right-3 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
            <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                <Table>
                    <TableHeader>
                        <TableRow class="bg-gray-200 hover:bg-gray-300 dark:bg-gray-400">
                            <TableHead class="text-md text-center font-bold text-black"> No. </TableHead>
                            <TableHead class="text-md font-bold text-black">Kode Barang</TableHead>
                            <TableHead class="text-md font-bold text-black">Nama Barang</TableHead>
                            <TableHead class="text-md font-bold text-black">Barcode</TableHead>
                            <TableHead class="text-md font-bold text-black">Kategori</TableHead>
                            <TableHead class="text-md font-bold text-black">Satuan Dasar</TableHead>
                            <TableHead class="text-md text-center font-bold text-black"> Aksi </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="(barang, index) in props.table.data"
                            :key="barang.id"
                            class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                        >
                            <TableCell class="text-center">{{ (props.table.current_page - 1) * props.table.per_page + index + 1 }}</TableCell>
                            <TableCell>{{ barang.kode_barang }}</TableCell>
                            <TableCell>{{ barang.nama }}</TableCell>
                            <TableCell>{{ barang.barcode }}</TableCell>
                            <TableCell>{{ barang.kategori?.nama }}</TableCell>
                            <TableCell>{{ barang.dasar?.nama }}</TableCell>
                            <TableCell class="flex justify-center">
                                <div class="flex gap-1">
                                    <button
                                        @click="openEdit(barang)"
                                        class="inline-flex cursor-pointer items-center rounded-lg bg-yellow-500 px-2 py-2 text-white shadow hover:bg-yellow-400"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>
                                    <button
                                        @click="confirmDelete({ id: barang.id, nama: barang.nama })"
                                        class="inline-flex cursor-pointer items-center rounded-lg bg-red-700 px-2 py-2 text-white shadow hover:bg-red-600"
                                    >
                                        <Trash class="h-4 w-4" />
                                    </button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <!-- Dialog form Edit -->
                <Dialog v-model:open="editOpen">
                    <DialogContent class="sm:max-w-[450px]" @openAutoFocus="handleOpenAutoFocus" @interact-outside.prevent @escape-key-down.prevent>
                        <DialogHeader>
                            <DialogTitle>Edit Barang</DialogTitle>
                            <DialogDescription> Lengkapi semua kolom, lalu klik Simpan </DialogDescription>
                        </DialogHeader>

                        <form @submit.prevent="submitEdit">
                            <div class="grid gap-4 py-3">
                                <div class="flex flex-col gap-2">
                                    <Label for="kodeedit">Kode Barang</Label>
                                    <Input id="kodeedit" autocomplete="off" v-model="editForm.kode_barang" readonly />
                                    <div v-if="editForm.errors.kode_barang" class="text-sm text-red-600 italic">
                                        {{ editForm.errors.kode_barang }}
                                    </div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="Namaedit">Nama Barang</Label>
                                    <Input id="Namaedit" autocomplete="off" v-model="editForm.nama" />
                                    <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="barcodee">Barcode</Label>

                                    <div class="flex gap-2">
                                        <Input
                                            id="barcodee"
                                            autocomplete="off"
                                            v-model="editForm.barcode"
                                            type="text"
                                            class="flex-1 dark:border-gray-400 dark:bg-gray-800"
                                        />
                                        <button
                                            @click.prevent="scannerEditOpen = true"
                                            class="block h-9 transform cursor-pointer rounded bg-yellow-500 px-2 text-white transition duration-200 hover:bg-yellow-600 md:hidden"
                                        >
                                            <ScanBarcode />
                                        </button>
                                    </div>

                                    <div v-if="editForm.errors.barcode" class="text-sm text-red-600 italic">
                                        {{ editForm.errors.barcode }}
                                    </div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Combobox2
                                        v-model="selectedEditKategori"
                                        :items="kategorii ?? []"
                                        displayKey="nama"
                                        label="Kategori"
                                        placeholder="Pilih kategori"
                                        input-id="kategoriinput"
                                    />
                                    <div v-if="editForm.errors.kategori_id" class="text-sm text-red-600 italic">
                                        {{ editForm.errors.kategori_id }}
                                    </div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Combobox2
                                        v-model="selectedEditSatuan"
                                        :items="satuan ?? []"
                                        displayKey="nama"
                                        label="Satuan Dasar (Terkecil)"
                                        placeholder="Pilih satuan"
                                        input-id="satuanid"
                                    />
                                    <div v-if="editForm.errors.satuan_dasar_id" class="text-sm text-red-600 italic">
                                        {{ editForm.errors.satuan_dasar_id }}
                                    </div>
                                </div>
                            </div>

                            <DialogFooter>
                                <DialogClose as-child>
                                    <Button
                                        type="button"
                                        :disabled="editForm.processing"
                                        class="cursor-pointer bg-red-700 hover:bg-red-800"
                                        @click="closeEdit"
                                    >
                                        Batal
                                    </Button>
                                </DialogClose>
                                <Button type="submit" :disabled="editForm.processing" class="cursor-pointer bg-indigo-700 hover:bg-indigo-600"
                                    >Simpan</Button
                                >
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
                <!-- Akhir Form Dialog -->

                <!-- Dialog Hapus -->
                <Dialog v-model:open="showDeleteDialog">
                    <DialogContent class="sm:max-w-md" @interact-outside.prevent>
                        <DialogHeader>
                            <DialogTitle>Konfirmasi Hapus</DialogTitle>
                            <DialogDescription class="text-black dark:text-white"
                                >Yakin ingin menghapus <strong>{{ itemToDelete?.nama }}</strong
                                >?
                            </DialogDescription>
                        </DialogHeader>

                        <DialogFooter>
                            <Button
                                @click="showDeleteDialog = false"
                                :disabled="proses"
                                variant="ghost"
                                class="cursor-pointer bg-gray-200 text-black hover:bg-gray-300 dark:text-black dark:hover:bg-gray-300"
                            >
                                Tidak
                            </Button>
                            <Button @click="handleDelete" :disabled="proses" class="cursor-pointer bg-red-700 hover:bg-red-800"> Ya, Hapus </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
                <!--Akhir Dialog Hapus -->

                <!-- Dialog Kamera Scanner Tambah-->
                <Dialog v-model:open="scannerOpen">
                    <DialogContent class="overflow-hidden sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Scan Barcode</DialogTitle>
                            <DialogDescription> Arahkan kamera ke barcode barang untuk memindai. </DialogDescription>
                        </DialogHeader>
                        <div class="h-60 overflow-hidden rounded">
                            <BarcodeScanner @scanned="handleScanned" />
                        </div>

                        <DialogFooter>
                            <Button type="button" class="mt-4 w-full bg-gray-200 text-gray-700" @click="scannerOpen = false"> Batal </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
                <!-- Akhir Dialog Kamera Scanner Tambah-->
                <!-- Dialog Kamera Scanner Edit-->
                <Dialog v-model:open="scannerEditOpen">
                    <DialogContent class="overflow-hidden sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Scan Barcode</DialogTitle>
                            <DialogDescription> Arahkan kamera ke barcode barang untuk memindai. </DialogDescription>
                        </DialogHeader>
                        <div class="h-60 overflow-hidden rounded">
                            <BarcodeScanner @scanned="handleScannedEdit" />
                        </div>

                        <DialogFooter>
                            <Button type="button" class="mt-4 w-full bg-gray-200 text-gray-700" @click="scannerEditOpen = false"> Batal </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
                <!-- Akhir Dialog Kamera Scanner Edit-->
            </div>
            <div class="relative mt-1 flex flex-col-reverse items-start gap-1 md:flex-row md:items-center md:justify-between">
                <p class="text-sm whitespace-nowrap text-muted-foreground">{{ table.data.length }} dari {{ table.total }} data</p>
                <div class="self-center md:absolute md:left-1/2 md:-translate-x-1/2">
                    <PaginationComponent :links="table.links" :total="table.total" :per-page="table.per_page" :current-page="table.current_page" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
