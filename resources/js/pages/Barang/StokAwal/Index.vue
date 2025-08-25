<script setup lang="ts">
import { Button } from '@/components/ui/button';
import Combobox2 from '@/components/ui/combobox/Combobox2.vue';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import VueDatePicker from '@vuepic/vue-datepicker';
import '@vuepic/vue-datepicker/dist/main.css';
import { id } from 'date-fns/locale';
import { Pencil, Plus, RotateCcw, Save, Trash } from 'lucide-vue-next';
import { vMaska } from 'maska/vue';
import { TooltipArrow, TooltipContent, TooltipPortal, TooltipProvider, TooltipRoot, TooltipTrigger } from 'reka-ui';
import { ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Barang',
        href: '',
    },
    {
        title: 'Stok Awal',
        href: '/stokawal',
    },
];
const editOpen = ref(false);
function openEdit() {
    editOpen.value = true;
}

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

//Form Simpan
const form = useForm<{
    barang_id: number | null;
    satuan_id: number | null;
    jumlah: number;
    konversi: number;
    total_dasar: number;
    harga_beli: number;
    no_batch: string;
    expired: string | null;
    produsen_id: number | null;
}>({
    barang_id: null,
    satuan_id: null,
    jumlah: 0,
    konversi: 0,
    total_dasar: 0,
    harga_beli: 0,
    no_batch: '',
    expired: '',
    produsen_id: null,
});

//Terima data dari kontroller
const props = defineProps<{
    barang: Array<{
        id: number;
        nama: string;
        satuan_dasar_id: number;
        dasar?: {
            id: number;
            nama: string;
        };
    }>;
    satuan: Array<{
        id: number;
        nama: string;
    }>;
    produsen: Array<{
        id: number;
        nama: string;
    }>;
    drafts: Array<{
        barang_id: number;
        satuan_id: number;
        jumlah: string;
        konversi: string;
        total_dasar: string;
        harga_beli: number;
        harga_beli_satuan: number;
        no_batch: string;
        expired: string | null;
        produsen_id: number;
    }>;
}>();

//Untuk hitung perkalian nich
watch(
    () => [form.jumlah, form.konversi],
    ([jumlah, konversi]) => {
        form.total_dasar = jumlah * konversi;
    },
);

//data combobox
const selectedBarang = ref<{
    id: number;
    nama: string;
    satuan_dasar_id: number;
    dasar?: { id: number; nama: string };
} | null>(null);

const selectedSatuan = ref<{
    id: number;
    nama: string;
} | null>(null);

const selectedProdusen = ref<{
    id: number;
    nama: string;
} | null>(null);

//Auto fill Input SatuanDasar
const selectedSatuanDasar = ref<string>('');

watch(selectedBarang, (val) => {
    selectedSatuanDasar.value = val?.dasar?.nama ?? '';
    //Ini biar form barang_id dapat nilai
    form.barang_id = val?.id ?? null;
});

//Ini biar form satuan_id dapat nilai
watch(selectedSatuan, (val) => {
    form.satuan_id = val?.id ?? null;
});

//Ini biar form produsen_id dapat nilai
watch(selectedProdusen, (val) => {
    form.produsen_id = val?.id ?? null;
});

//Pilih Tanggal
const date = ref();
watch(date, (val) => {
    form.expired = val ?? '';
});

//Simpan
function handleSubmit() {
    form.post(route('stokawal.draft'), {
        onSuccess: () => {
            form.reset();
            selectedBarang.value = null;
            selectedSatuan.value = null;
            selectedSatuanDasar.value = '';
            date.value = '';
            selectedProdusen.value = null;
            editOpen.value = false;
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

//Cari nama, satuan dan produsen untuk session
function getNamaBarang(id: number) {
    return props.barang.find((b) => b.id === id)?.nama || '-';
}
function getNamaSatuan(id: number) {
    return props.satuan.find((s) => s.id === id)?.nama || '-';
}
function getNamaProdusen(id: number) {
    return props.produsen.find((x) => x.id === id)?.nama || '-';
}
function getNamaSatuanDasar(id: number) {
    return props.barang.find((j) => j.id === id)?.dasar?.nama || '-';
}

//Modal Hapus
const showResetDialog = ref(false);
const proses = ref(false);
function handleDelete() {
    proses.value = true;
    router.post(
        route('stokawal.draft.reset'),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                showResetDialog.value = false;
                proses.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Stok Awal" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="items-center justify-between">
                <h1 class="text-xl font-bold">Tambah Stok Awal</h1>
                <p class="pt-2 text-sm">Menu ini hanya digunakan untuk menambahkan stok barang pertama kali.</p>
            </div>
            <div class="flex w-full items-center justify-between gap-4">
                <!-- Tombol Tambah -->
                <Dialog v-model:open="editOpen">
                    <DialogContent
                        class="max-h-[90vh] overflow-y-auto sm:max-w-[450px] md:max-w-[700px]"
                        @interact-outside.prevent
                        @escape-key-down.prevent
                    >
                        <DialogHeader>
                            <DialogTitle>Tambah Stok Awal</DialogTitle>
                            <DialogDescription> Lengkapi semua kolom, lalu klik Simpan </DialogDescription>
                        </DialogHeader>

                        <form @submit.prevent="handleSubmit">
                            <div class="grid grid-cols-1 gap-2 py-3 md:grid-cols-2">
                                <!-- Kolom Nama -->
                                <div class="flex flex-col gap-2">
                                    <Combobox2
                                        :items="barang"
                                        displayKey="nama"
                                        label="Barang"
                                        placeholder="Pilih barang"
                                        input-id="barang_id"
                                        v-model="selectedBarang"
                                    />
                                    <div v-if="form.errors.barang_id" class="text-sm text-red-600 italic">{{ form.errors.barang_id }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Combobox2
                                        :items="satuan"
                                        displayKey="nama"
                                        label="Satuan Beli"
                                        placeholder="Pilih Satuan Umum"
                                        input-id="satuanumum"
                                        v-model="selectedSatuan"
                                    />
                                    <div v-if="form.errors.satuan_id" class="text-sm text-red-600 italic">{{ form.errors.satuan_id }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="Jumlah">Jumlah Satuan Beli</Label>
                                    <Input
                                        id="Jumlah"
                                        autocomplete="off"
                                        type="number"
                                        v-model="form.jumlah"
                                        class="dark:border-gray-400 dark:bg-gray-800"
                                    />
                                    <div v-if="form.errors.jumlah" class="text-sm text-red-600 italic">{{ form.errors.jumlah }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="konversi">Konversi(1 Satuan Beli, berapa Satuan Dasar)</Label>
                                    <Input
                                        id="konversi"
                                        autocomplete="off"
                                        v-model="form.konversi"
                                        type="number"
                                        class="dark:border-gray-400 dark:bg-gray-800"
                                    />
                                    <div v-if="form.errors.konversi" class="text-sm text-red-600 italic">{{ form.errors.konversi }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="Jumlah">Satuan Dasar</Label>
                                    <Input
                                        type="Text"
                                        id="dasar"
                                        autocomplete="off"
                                        placeholder="Masukkan Satuan Dasar"
                                        readonly
                                        v-model="selectedSatuanDasar"
                                        class="dark:border-gray-400 dark:bg-gray-800"
                                    />
                                    <div v-if="form.errors.satuan_id" class="text-sm text-red-600 italic">{{ form.errors.satuan_id }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="totaldasar">Total Dasar</Label>
                                    <Input
                                        id="totaldasar"
                                        autocomplete="off"
                                        v-model="form.total_dasar"
                                        readonly
                                        type="number"
                                        class="dark:border-gray-400 dark:bg-gray-800"
                                    />
                                    <div v-if="form.errors.total_dasar" class="text-sm text-red-600 italic">{{ form.errors.total_dasar }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="hargabeli">Harga Beli</Label>
                                    <Input
                                        id="hargabeli"
                                        type="number"
                                        autocomplete="off"
                                        v-model="form.harga_beli"
                                        class="dark:border-gray-400 dark:bg-gray-800"
                                    />
                                    <div v-if="form.errors.harga_beli" class="text-sm text-red-600 italic">{{ form.errors.harga_beli }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="batch">No. Batch</Label>
                                    <Input
                                        id="batch"
                                        autocomplete="off"
                                        placeholder="Masukkan No. Batch"
                                        v-model="form.no_batch"
                                        class="dark:border-gray-400 dark:bg-gray-800"
                                    />
                                    <div v-if="form.errors.no_batch" class="text-sm text-red-600 italic">{{ form.errors.no_batch }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Label for="tgl">Expired Date</Label>
                                    <Input id="tgl" class="hidden" />
                                    <VueDatePicker
                                        text-input
                                        v-model="date"
                                        model-type="yyyy-MM-dd"
                                        v-maska="'##/##/####'"
                                        :format-locale="id"
                                        format="dd/MM/yyyy"
                                        week-start="0"
                                        placeholder="Masukkan Tanggal Exp"
                                        :enable-time-picker="false"
                                    ></VueDatePicker>
                                    <div v-if="form.errors.expired" class="text-sm text-red-600 italic">{{ form.errors.expired }}</div>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <Combobox2
                                        :items="produsen"
                                        displayKey="nama"
                                        label="Produsen"
                                        placeholder="Pilih Produsen"
                                        input-id="produsen_tambah"
                                        v-model="selectedProdusen"
                                    />
                                    <div v-if="form.errors.produsen_id" class="text-sm text-red-600 italic">{{ form.errors.produsen_id }}</div>
                                </div>
                            </div>

                            <DialogFooter>
                                <DialogClose as-child>
                                    <Button type="button" class="cursor-pointer bg-red-700 hover:bg-red-800"> Batal </Button>
                                </DialogClose>
                                <Button type="submit" class="cursor-pointer bg-blue-600 hover:bg-blue-700">Tambah</Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
                <!-- Akhir Form Dialog -->
            </div>

            <div class="flex items-start gap-4">
                <div class="flex-1 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                    <Table>
                        <TableHeader>
                            <TableRow class="bg-gray-200 hover:bg-gray-300">
                                <TableHead class="text-md text-center font-bold text-black">No.</TableHead>
                                <TableHead class="text-md font-bold text-black">Nama Barang</TableHead>
                                <TableHead class="text-md font-bold text-black">Satuan Beli</TableHead>
                                <TableHead class="text-md font-bold text-black">Jumlah</TableHead>
                                <TableHead class="text-md font-bold text-black">Konversi</TableHead>
                                <TableHead class="text-md font-bold text-black">Satuan Dasar</TableHead>
                                <TableHead class="text-md font-bold text-black">Total</TableHead>
                                <TableHead class="text-md font-bold text-black">Harga Beli</TableHead>
                                <TableHead class="text-md font-bold text-black">Harga Satuan</TableHead>
                                <TableHead class="text-md font-bold text-black">No Batch</TableHead>
                                <TableHead class="text-md font-bold text-black">Expired Date</TableHead>
                                <TableHead class="text-md font-bold text-black">Produsen</TableHead>
                                <TableHead class="text-md text-center font-bold text-black">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="drafts.length === 0" class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700">
                                <TableCell colspan="12" class="py-4 text-center text-gray-500">Tidak Ada Data</TableCell>
                            </TableRow>
                            <TableRow
                                v-else
                                v-for="(item, i) in props.drafts"
                                :key="i"
                                class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                            >
                                <TableCell class="text-center">{{ i + 1 }}</TableCell>
                                <TableCell>{{ getNamaBarang(item.barang_id) }}</TableCell>
                                <TableCell>{{ getNamaSatuan(item.satuan_id) }}</TableCell>
                                <TableCell>{{ item.jumlah }}</TableCell>
                                <TableCell>{{ item.konversi }}</TableCell>
                                <TableCell>{{ getNamaSatuanDasar(item.barang_id) }}</TableCell>
                                <TableCell>{{ item.total_dasar }}</TableCell>
                                <TableCell>Rp. {{ formatAngka(item.harga_beli) }}</TableCell>
                                <TableCell>Rp. {{ formatAngka(item.harga_beli_satuan) }}</TableCell>
                                <TableCell>{{ item.no_batch }}</TableCell>
                                <TableCell>{{ item.expired }}</TableCell>
                                <TableCell>{{ getNamaProdusen(item.produsen_id) }}</TableCell>
                                <TableCell class="flex justify-center">
                                    <div class="flex gap-1">
                                        <button
                                            class="inline-flex items-center rounded-lg bg-yellow-500 px-2 py-2 text-white shadow hover:bg-red-600"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>
                                        <button class="inline-flex items-center rounded-lg bg-red-700 px-2 py-2 text-white shadow hover:bg-red-600">
                                            <Trash class="h-4 w-4" />
                                        </button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <!-- KANAN: TOMBOL -->
                <div class="flex flex-col gap-2">
                    <TooltipProvider>
                        <TooltipRoot>
                            <TooltipTrigger>
                                <Button @click="openEdit" class="inline-flex cursor-pointer items-center bg-indigo-600 text-white hover:bg-indigo-700"
                                    ><Plus class="h-6 w-6" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipPortal>
                                <TooltipContent
                                    side="left"
                                    class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 rounded-lg bg-indigo-700 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                    :side-offset="5"
                                >
                                    Tambah
                                    <TooltipArrow class="fill-indigo-700" :width="12" :height="6" />
                                </TooltipContent>
                            </TooltipPortal>
                        </TooltipRoot>
                    </TooltipProvider>
                    <TooltipProvider>
                        <TooltipRoot>
                            <TooltipTrigger>
                                <Button
                                    :disabled="drafts.length === 0 || form.processing"
                                    @click="router.post(route('stokawal.commit'))"
                                    class="inline-flex cursor-pointer items-center bg-green-600 text-white hover:bg-green-700"
                                    ><Save class="h-6 w-6"
                                /></Button>
                            </TooltipTrigger>
                            <TooltipPortal>
                                <TooltipContent
                                    side="left"
                                    class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 rounded-md bg-green-700 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                    :side-offset="5"
                                >
                                    Simpan
                                    <TooltipArrow class="fill-green-700" :width="12" :height="6" />
                                </TooltipContent>
                            </TooltipPortal>
                        </TooltipRoot>
                    </TooltipProvider>
                    <TooltipProvider>
                        <TooltipRoot>
                            <TooltipTrigger>
                                <Button
                                    :disabled="drafts.length === 0 || form.processing"
                                    @click="showResetDialog = true"
                                    class="inline-flex cursor-pointer items-center bg-red-700 text-white hover:bg-red-800"
                                    ><RotateCcw class="h-6 w-6"
                                /></Button>
                            </TooltipTrigger>
                            <TooltipPortal>
                                <TooltipContent
                                    side="left"
                                    class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 rounded-md bg-red-800 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                    :side-offset="5"
                                >
                                    Reset
                                    <TooltipArrow class="fill-red-800" :width="12" :height="6" />
                                </TooltipContent>
                            </TooltipPortal>
                        </TooltipRoot>
                    </TooltipProvider>
                </div>
            </div>
            <!-- Dialog Reset -->
            <Dialog v-model:open="showResetDialog">
                <DialogContent class="sm:max-w-md" @interact-outside.prevent>
                    <DialogHeader>
                        <DialogTitle>Konfirmasi Hapus</DialogTitle>
                        <DialogDescription class="text-black dark:text-white">Yakin ingin menghapus semua data di dalam table? </DialogDescription>
                    </DialogHeader>

                    <DialogFooter>
                        <Button
                            @click="showResetDialog = false"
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
            <!--Akhir Dialog Reset -->
        </div>
    </AppLayout>
</template>
