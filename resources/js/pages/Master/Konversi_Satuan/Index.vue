<script setup lang="ts">
import { Button } from '@/components/ui/button';
import Combobox2 from '@/components/ui/combobox/Combobox2.vue';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PaginationComponent from '@/components/ui/pagination/PaginationComponent.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Search, Trash, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Master',
        href: '',
    },
    {
        title: 'Konversi Satuan',
        href: '/konversi',
    },
];

//Terima data dari kontroller
const props = defineProps<{
    filters: {
        search?: string;
    };
    konversi: {
        data: Array<{
            id: number;
            kode_barang: string;
            nama_barang: string;
            barang_id: number;

            satuan_1_id: number;
            satuan_1_nama: string;

            satuan_2_id: number;
            satuan_2_nama: string;
            jumlah_2: number;

            satuan_3_id: number;
            satuan_3_nama: string;
            jumlah_3: number;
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
    barang: Array<{ id: number; nama: string }>;
    satuan: Array<{ id: number; nama: string }>;
}>();

//Combobox
const selectedSatuan1 = ref<{ id: number; nama: string } | null>(null);
const selectedSatuan2 = ref<{ id: number; nama: string } | null>(null);
const selectedSatuan3 = ref<{ id: number; nama: string } | null>(null);
const selectedBarang = ref<{
    id: number;
    nama: string;
    satuan_dasar_id: number;
    dasar: { id: number; nama: string };
} | null>(null);

//Auto fill Input SatuanDasar
const selectedSatuanDasar = ref<string>('');
watch(selectedBarang, (val) => {
    selectedSatuanDasar.value = val?.dasar?.nama ?? '';
});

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
        route('konversi.index'),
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

//Form Simpan
const form = useForm<{
    barang_id: number | null;
    satuan_1_id: number | null;
    satuan_2_id: number | null;
    jumlah_2: string;
    satuan_3_id: number | null;
    jumlah_3: string;
}>({
    barang_id: null,
    satuan_1_id: null,
    satuan_2_id: null,
    jumlah_2: '',
    satuan_3_id: null,
    jumlah_3: '',
});

watch(selectedBarang, (val) => {
    form.satuan_1_id = val?.satuan_dasar_id ?? null;
    form.barang_id = val?.id ?? null;
});

watch(selectedSatuan2, (val) => {
    form.satuan_2_id = val?.id ?? null;
});
watch(selectedSatuan3, (val) => {
    form.satuan_3_id = val?.id ?? null;
});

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

//Simpan
function handleSubmit() {
    form.transform((data) => ({
        ...data,
        current_page: props.konversi.current_page,
        search: search.value,
    })).post(route('konversi.store'), {
        onSuccess: () => {
            form.reset();
            selectedBarang.value = null;
            selectedSatuan2.value = null;
            selectedSatuan3.value = null;
        },
    });
}
//Batal
function handleCancel() {
    form.reset();
    form.clearErrors();
    selectedBarang.value = null;
    selectedSatuan1.value = null;
    selectedSatuan2.value = null;
    selectedSatuan3.value = null;
}

// Edit modal
const editOpen = ref(false);

// Form edit
const editForm = useForm<{
    id: number | null;
    barang_id: number | null;
    satuan_1_id: number | null;
    satuan_2_id: number | null;
    jumlah_2: string;
    satuan_3_id: number | null;
    jumlah_3: string;
}>({
    id: null,
    barang_id: null,
    satuan_1_id: null,
    satuan_2_id: null,
    jumlah_2: '',
    satuan_3_id: null,
    jumlah_3: '',
});

//Edit
const selectedEditBarang = ref<string>();
const selectedEditSatuan1 = ref<string>();
const selectedEditSatuan2 = ref<{ id: number; nama: string } | null>(null);
const selectedEditSatuan3 = ref<{ id: number; nama: string } | null>(null);

//Buka Edit
function openEdit(konversi: any) {
    editOpen.value = true;

    editForm.id = konversi.id;
    editForm.barang_id = konversi.barang_id;
    editForm.satuan_1_id = konversi.satuan_1_id;
    editForm.satuan_2_id = konversi.satuan_2_id;
    editForm.satuan_3_id = konversi.satuan_3_id;
    editForm.jumlah_2 = konversi.jumlah_2?.toString() ?? '';
    editForm.jumlah_3 = konversi.jumlah_3?.toString() ?? '';

    selectedEditBarang.value = konversi.nama_barang;
    selectedEditSatuan1.value = konversi.satuan_1_nama;
    selectedEditSatuan2.value = props.satuan.find((s) => s.id === konversi.satuan_2_id) ?? null;
    selectedEditSatuan3.value = props.satuan.find((s) => s.id === konversi.satuan_3_id) ?? null;
}

watch(selectedEditSatuan2, (val) => {
    editForm.satuan_2_id = val?.id ?? null;
});

watch(selectedEditSatuan3, (val) => {
    editForm.satuan_3_id = val?.id ?? null;
});

//Simpan Edit
function submitEdit() {
    editForm
        .transform((data) => ({
            ...data,
            current_page: props.konversi.current_page,
            search: search.value,
        }))
        .put(route('konversi.update', editForm.id), {
            onSuccess: () => {
                editOpen.value = false;
            },
        });
}

//Batal Edit
function closeEdit() {
    editForm.reset();
    editForm.clearErrors();
    editOpen.value = false;
}

// Hapus
const showDeleteDialog = ref(false);
const itemToDelete = ref<{ id: number; nama: string } | null>(null);
const proses = ref(false);

// Tampilkan dialog konfirmasi hapus
function confirmDelete(konversi: { id: number; nama: string }) {
    itemToDelete.value = konversi;
    showDeleteDialog.value = true;
}

// Proses hapus data
function handleDelete() {
    if (!itemToDelete.value?.id) return;

    proses.value = true;
    console.log(route('konversi.destroy', itemToDelete.value.id));

    router.delete(route('konversi.destroy', itemToDelete.value.id), {
        data: {
            page: props.konversi.current_page,
            search: search.value,
        },
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
        onError: () => {
            toast.error('Gagal menghapus data konversi');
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
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="grid items-start gap-4 md:grid-cols-3">
                <div class="rounded-xl border p-4 shadow-md">
                    <div class="flex items-center justify-between pb-2">
                        <h1 class="pb-3 text-xl font-bold">Tambah konversi</h1>
                    </div>
                    <form @submit.prevent="handleSubmit">
                        <div class="grid gap-4 py-3">
                            <div class="flex flex-col gap-2">
                                <Combobox2
                                    v-model="selectedBarang"
                                    :items="barang"
                                    displayKey="nama"
                                    label="Nama Barang"
                                    placeholder="Pilih Barang"
                                    input-id="barang_id"
                                />
                                <p v-if="form.errors.barang_id" class="text-sm text-red-600 italic">{{ form.errors.barang_id }}</p>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="dasar">Satuan Dasar(Level 1)</Label>
                                <Input
                                    type="Text"
                                    id="dasar"
                                    autocomplete="off"
                                    readonly
                                    v-model="selectedSatuanDasar"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="form.errors.satuan_1_id" class="text-sm text-red-600 italic">{{ form.errors.satuan_1_id }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Combobox2
                                    v-model="selectedSatuan2"
                                    :items="satuan"
                                    displayKey="nama"
                                    label="Satuan Level 2"
                                    placeholder="Pilih Satuan"
                                    input-id="satuan_2_id"
                                />
                                <div v-if="form.errors.satuan_2_id" class="text-sm text-red-600 italic">{{ form.errors.satuan_2_id }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="jumlah_2">Jumlah</Label>
                                <Input
                                    type="number"
                                    id="jumlah_2"
                                    autocomplete="off"
                                    v-model="form.jumlah_2"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="form.errors.jumlah_2" class="text-sm text-red-600 italic">{{ form.errors.jumlah_2 }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Combobox2
                                    v-model="selectedSatuan3"
                                    :items="satuan"
                                    displayKey="nama"
                                    label="Satuan Level 3"
                                    placeholder="Pilih Satuan"
                                    input-id="satuan_id"
                                />
                                <div v-if="form.errors.satuan_3_id" class="text-sm text-red-600 italic">{{ form.errors.satuan_3_id }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="jumlah_3">Jumlah</Label>
                                <Input
                                    type="number"
                                    id="jumlah_3"
                                    autocomplete="off"
                                    v-model="form.jumlah_3"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="form.errors.jumlah_3" class="text-sm text-red-600 italic">{{ form.errors.jumlah_3 }}</div>
                            </div>
                        </div>
                        <div class="space-x-3 pt-4">
                            <Button
                                type="button"
                                :disabled="form.processing"
                                class="cursor-pointer bg-red-700 hover:bg-red-800"
                                @click="handleCancel"
                            >
                                Batal
                            </Button>
                            <Button type="submit" :disabled="form.processing" class="cursor-pointer bg-indigo-600 hover:bg-indigo-700">Simpan</Button>
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto rounded-xl border p-4 shadow-md md:col-span-2">
                    <div class="flex flex-col pb-4 md:flex-row md:items-center md:justify-between">
                        <h1 class="text-xl font-bold">Data konversi</h1>
                        <div class="relative w-full md:w-70">
                            <Input v-model="search" type="text" placeholder="Cari konversi" class="w-full rounded-lg px-10 py-2 shadow-md" />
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
                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-gray-200 hover:bg-gray-300">
                                    <TableHead class="text-md text-center font-bold text-black"> No. </TableHead>
                                    <TableHead class="text-md font-bold text-black">Kode Barang</TableHead>
                                    <TableHead class="text-md font-bold text-black">Nama Barang</TableHead>
                                    <TableHead class="text-md font-bold text-black">Satuan level 1</TableHead>
                                    <TableHead class="text-md font-bold text-black">Satuan level 2</TableHead>
                                    <TableHead class="text-md font-bold text-black">Jumlah</TableHead>
                                    <TableHead class="text-md font-bold text-black">Satuan level 3</TableHead>
                                    <TableHead class="text-md font-bold text-black">Jumlah</TableHead>
                                    <TableHead class="text-md sticky right-0 z-10 text-center font-bold text-black">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(konversi, index) in props.konversi.data"
                                    :key="konversi.id"
                                    class="dark:border-gray-300 dark:bg-gray-800"
                                >
                                    <TableCell class="text-center">{{
                                        (props.konversi.current_page - 1) * props.konversi.per_page + index + 1
                                    }}</TableCell>
                                    <TableCell>{{ konversi.kode_barang }}</TableCell>
                                    <TableCell>{{ konversi.nama_barang }}</TableCell>
                                    <TableCell>{{ konversi.satuan_1_nama }}</TableCell>
                                    <TableCell>{{ konversi.satuan_2_nama }}</TableCell>
                                    <TableCell>
                                        <span v-if="konversi.jumlah_2"> {{ konversi.jumlah_2 }} {{ konversi.satuan_1_nama }} </span>
                                        <span v-else>-</span>
                                    </TableCell>
                                    <TableCell>{{ konversi.satuan_3_nama }}</TableCell>
                                    <TableCell>
                                        <span v-if="konversi.jumlah_3"> {{ konversi.jumlah_3 }} {{ konversi.satuan_2_nama }} </span>
                                        <span v-else>-</span>
                                    </TableCell>

                                    <TableCell class="sticky right-0 z-10 flex justify-center bg-white dark:bg-gray-800">
                                        <div class="flex gap-1">
                                            <button
                                                @click="openEdit(konversi)"
                                                class="inline-flex cursor-pointer items-center rounded-lg bg-yellow-500 px-2 py-2 text-white shadow hover:bg-yellow-400"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </button>
                                            <button
                                                @click="confirmDelete({ id: konversi.id, nama: konversi.nama_barang })"
                                                class="inline-flex cursor-pointer items-center rounded-lg bg-red-700 px-2 py-2 text-white shadow hover:bg-red-600"
                                            >
                                                <Trash class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <div class="relative flex flex-col-reverse items-start gap-1 pt-4 md:flex-row md:items-center md:justify-between">
                        <p class="text-sm whitespace-nowrap text-muted-foreground">{{ konversi.data.length }} dari {{ konversi.total }} data</p>
                        <div class="self-center md:absolute md:left-1/2 md:-translate-x-1/2">
                            <PaginationComponent
                                :links="konversi.links"
                                :total="konversi.total"
                                :per-page="konversi.per_page"
                                :current-page="konversi.current_page"
                                :query="{
                                    search: search,
                                }"
                            />
                        </div>
                    </div>
                </div>
            </div>
            <!-- Dialog form Edit -->
            <Dialog v-model:open="editOpen">
                <DialogContent class="sm:max-w-[450px]" @openAutoFocus="handleOpenAutoFocus" @interact-outside.prevent @escape-key-down.prevent>
                    <DialogHeader>
                        <DialogTitle>Edit konversi</DialogTitle>
                        <DialogDescription> Lengkapi semua kolom, lalu klik Simpan </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submitEdit">
                        <div class="grid gap-4 py-3">
                            <div class="flex flex-col gap-2">
                                <Label for="nama">Barang</Label>
                                <Input
                                    type="text"
                                    v-model="selectedEditBarang"
                                    id="nama"
                                    autocomplete="off"
                                    readonly
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="editForm.errors.barang_id" class="text-sm text-red-600 italic">{{ editForm.errors.barang_id }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="dasar">Satuan Dasar (Level 1)</Label>
                                <Input
                                    type="text"
                                    v-model="selectedEditSatuan1"
                                    id="dasar"
                                    autocomplete="off"
                                    readonly
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="editForm.errors.satuan_1_id" class="text-sm text-red-600 italic">{{ editForm.errors.satuan_1_id }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Combobox2
                                    v-model="selectedEditSatuan2"
                                    :items="satuan"
                                    displayKey="nama"
                                    label="Satuan Level 2"
                                    placeholder="Pilih Satuan"
                                    input-id="satuan_2_id"
                                />
                                <div v-if="editForm.errors.satuan_2_id" class="text-sm text-red-600 italic">{{ editForm.errors.satuan_2_id }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="jumlah_2">Jumlah</Label>
                                <Input
                                    type="number"
                                    id="jumlah_2"
                                    autocomplete="off"
                                    v-model="editForm.jumlah_2"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="editForm.errors.jumlah_2" class="text-sm text-red-600 italic">{{ editForm.errors.jumlah_2 }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Combobox2
                                    v-model="selectedEditSatuan3"
                                    :items="satuan"
                                    displayKey="nama"
                                    label="Satuan Level 3"
                                    placeholder="Pilih Satuan"
                                    input-id="satuan_3_id"
                                />
                                <div v-if="editForm.errors.satuan_3_id" class="text-sm text-red-600 italic">{{ editForm.errors.satuan_3_id }}</div>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="jumlah_3">Jumlah</Label>
                                <Input
                                    type="number"
                                    id="jumlah_3"
                                    autocomplete="off"
                                    v-model="editForm.jumlah_3"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="editForm.errors.jumlah_3" class="text-sm text-red-600 italic">{{ editForm.errors.jumlah_3 }}</div>
                            </div>
                        </div>
                        <div class="space-x-3 pt-4">
                            <Button
                                type="button"
                                :disabled="editForm.processing"
                                class="cursor-pointer bg-red-700 hover:bg-red-800"
                                @click="closeEdit"
                            >
                                Batal
                            </Button>
                            <Button type="submit" :disabled="editForm.processing" class="cursor-pointer bg-indigo-600 hover:bg-indigo-700">
                                Simpan
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
            <!-- Akhir Form Dialog Edit -->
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
        </div>
    </AppLayout>
</template>
