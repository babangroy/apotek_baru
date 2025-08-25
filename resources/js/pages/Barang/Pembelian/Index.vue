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
import axios from 'axios';
import { id } from 'date-fns/locale';
import { Download, Eraser, History, Plus, SaveAll, Trash, Trash2 } from 'lucide-vue-next';
import { TooltipArrow, TooltipContent, TooltipPortal, TooltipProvider, TooltipRoot, TooltipTrigger } from 'reka-ui';
import { computed, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Barang',
        href: '',
    },
    {
        title: 'Pembelian',
        href: '/pembelian',
    },
];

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

//Tipe Data
interface BarangItem {
    id: number;
    barang_id: number;
    barang: {
        nama: string;
        kode_barang: string;
        satuan_dasar_id: number;
    };
    satuan_1_id: number;
    jumlah_2: number;
    satuan_2_id: number;
    jumlah_3: number | null;
    satuan_3_id: number | null;
    satuanLevel1: { id: number; nama: string };
    satuanLevel2: { id: number; nama: string };
    satuanLevel3: { id: number; nama: string } | null;
}

const props = defineProps<{
    barang: BarangItem[];
    produsen: { id: number; nama: string }[];
    supplier: { id: number; nama: string }[];
    draftFaktur: {
        supplier_id: number | null;
        nomor_faktur: string;
        tanggal_faktur: string;
        tanggal_jatuh_tempo: string;
        persen_ppn: number;
        diskon_persen: number;
        diskon_nominal: number;
    } | null;
    draftDetails?: Array<{
        barang_id: number;
        satuan_id: number;
        jumlah: number;
        diskon_nominal: number;
        harga_satuan: number;
        jumlah_dasar: number;
        harga_per_dasar: number;
        total: number;
        grandtotaldasar: number;
        ppn_nominal: number;
        subtotal: number;
        grandtotalsemua: number;
        no_batch: string;
        expired: string;
        produsen_id: string;

        barang_nama: string;
        satuan_nama: string;
        produsen_nama: string;
    }>;
}>();

//Cek apakah faktur kosong/berisi
const isReadonly = computed(() => props.draftFaktur !== null);

//Tipe Data
type BarangOption = {
    id: number;
    nama: string;
    kode_barang: string;
    satuan_dasar_id: number;
};

type Satuan = {
    id: number;
    nama: string;
};

const barangOptions = ref<BarangOption[]>([]);
const selectedBarang = ref<BarangOption | null>(null);
const satuanOptions = ref<Satuan[]>([]);
const selectedSatuan = ref<Satuan | null>(null);
const selectedProdusen = ref<{ id: number; nama: string } | null>(null);
const selectedSupplier = ref<{ id: number; nama: string } | null>(null);

// Ambil daftar barang dengan konversi
onMounted(async () => {
    try {
        const { data } = await axios.get('/barang-dengan-konversi');
        barangOptions.value = data;
    } catch (err) {
        console.error('Gagal load barang:', err);
    }
});

// Ambil satuan berdasarkan barang yang dipilih
watch(selectedBarang, async (barang) => {
    selectedSatuan.value = null;
    satuanOptions.value = [];

    if (!barang) return;

    try {
        const { data } = await axios.get(`/barang/${barang.id}/konversi`);
        const satuans: Satuan[] = [];
        if (data.satuan1) satuans.push(data.satuan1);
        if (data.satuan2) satuans.push(data.satuan2);
        if (data.satuan3) satuans.push(data.satuan3);
        satuanOptions.value = satuans;
    } catch (err) {
        console.error('Gagal load satuan:', err);
    }
});

//Tanggal
const tglfaktur = ref();
const tgltempo = ref();
const tglexd = ref();

//Buka Dialog Tambah
const addOpen = ref(false);
function openAdd() {
    addOpen.value = true;
}

//Form draft faktur
const fakturForm = useForm<{
    supplier_id: number | null;
    nomor_faktur: string;
    tanggal_faktur: string;
    tanggal_jatuh_tempo: string;
    persen_ppn: number;
    diskon_persen: number;
    diskon_nominal: number;
}>({
    supplier_id: null,
    nomor_faktur: '',
    tanggal_faktur: '',
    tanggal_jatuh_tempo: '',
    persen_ppn: 0,
    diskon_persen: 0,
    diskon_nominal: 0,
});
watch(selectedSupplier, (val) => {
    fakturForm.supplier_id = val?.id ?? null;
});
watch(tglfaktur, (val) => {
    fakturForm.tanggal_faktur = val || '';
});
watch(tgltempo, (val) => {
    fakturForm.tanggal_jatuh_tempo = val || '';
});

//Kalau masih ada season, maka tampil:
onMounted(() => {
    if (props.draftFaktur) {
        fakturForm.supplier_id = props.draftFaktur.supplier_id;
        fakturForm.nomor_faktur = props.draftFaktur.nomor_faktur;
        fakturForm.tanggal_faktur = props.draftFaktur.tanggal_faktur;
        fakturForm.tanggal_jatuh_tempo = props.draftFaktur.tanggal_jatuh_tempo;
        fakturForm.persen_ppn = props.draftFaktur.persen_ppn;
        fakturForm.diskon_persen = props.draftFaktur.diskon_persen;
        fakturForm.diskon_nominal = props.draftFaktur.diskon_nominal;

        // Jika kamu pakai selectedSupplier atau date picker input manual, set juga:
        selectedSupplier.value = props.supplier.find((s) => s.id === props.draftFaktur!.supplier_id) ?? null;
        tglfaktur.value = props.draftFaktur.tanggal_faktur;
        tgltempo.value = props.draftFaktur.tanggal_jatuh_tempo;
    }
});

//Form detil barang
const detailForm = useForm<{
    barang_id: number | null;
    satuan_id: number | null;
    jumlah: number;
    harga_satuan: number;
    no_batch: string;
    expired: string;
    produsen_id: number | null;
}>({
    barang_id: null,
    satuan_id: null,
    jumlah: 0,
    harga_satuan: 0,
    no_batch: '',
    expired: '',
    produsen_id: null,
});

watch(selectedProdusen, (val) => {
    detailForm.produsen_id = val?.id ?? null;
});
watch(selectedBarang, (val) => {
    detailForm.barang_id = val?.id ?? null;
});
watch(selectedSatuan, (val) => {
    detailForm.satuan_id = val?.id ?? null;
});
watch(tglexd, (val) => {
    detailForm.expired = val || '';
});

// Reset Faktur
function resetFaktur() {
    fakturForm.reset();
    fakturForm.clearErrors();
    selectedSupplier.value = null;
    tgltempo.value = null;
    tglfaktur.value = null;
    fakturForm.nomor_faktur = '';
    fakturForm.persen_ppn = 0;
    fakturForm.diskon_persen = 0;
}

// Simpan faktur ke session
function simpanFaktur() {
    if (isReadonly.value) return;
    fakturForm.post(route('faktur.draft'), {
        preserveScroll: true,
    });
}

// Reset Tambah detail barang ke session
function resettambahDetail() {
    selectedBarang.value = null;
    selectedSatuan.value = null;
    selectedProdusen.value = null;
    detailForm.jumlah = 0;
    detailForm.harga_satuan = 0;
    detailForm.no_batch = '';
    tglexd.value = '';
    detailForm.clearErrors();
}

// Tambah detail barang ke session
function tambahDetail() {
    detailForm.post(route('detail_barang.draft'), {
        preserveScroll: true,
        onSuccess: () => {
            resettambahDetail();
            addOpen.value = false;
        },
    });
}

// Final simpan semua ke DB
function finalSimpan() {
    router.post(
        route('pembelian.final'),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                fakturForm.reset();
                selectedSupplier.value = null;
                tgltempo.value = null;
                tglfaktur.value = null;
                fakturForm.clearErrors();
                fakturForm.nomor_faktur = '';
                fakturForm.persen_ppn = 0;
                fakturForm.diskon_persen = 0;
            },
        },
    );
}

// Reset draft pembelian
function hapusDetail(index: number) {
    router.delete(route('detail.hapus', index));
}

//Modal Hapus
const showResetDialog = ref(false);
const proses = ref(false);
function handleDelete() {
    proses.value = true;
    router.post(
        route('reset_pembelian.draft'),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                showResetDialog.value = false;
                proses.value = false;
                resettambahDetail();
                resetFaktur();
            },
        },
    );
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

//Format Tanggal
function formatTanggal(tanggal: string): string {
    const date = new Date(tanggal);
    if (isNaN(date.getTime())) return '-';
    const options: Intl.DateTimeFormatOptions = {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    };
    return date.toLocaleDateString('id-ID', options);
}

//Hitung Grand
const grandtotal = computed(() => props.draftDetails?.reduce((sum, item) => sum + item.total, 0));
const granddiskon = computed(() => props.draftDetails?.reduce((sum, item) => sum + item.diskon_nominal, 0));
const grandsubtotal = computed(() => props.draftDetails?.reduce((sum, item) => sum + item.subtotal, 0));
const grandtotalPpn = computed(() => props.draftDetails?.reduce((sum, item) => sum + (item.ppn_nominal ?? 0), 0));
const grandtotalfinal = computed(() => props.draftDetails?.reduce((sum, item) => sum + item.grandtotalsemua, 0));
</script>

<template>
    <Head title="Stok Awal" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="items-center justify-between">
                <h1 class="text-xl font-bold">Pembelian Per Faktur</h1>
            </div>
            <form @submit.prevent="simpanFaktur">
                <div class="grid grid-cols-1 items-end gap-2 rounded-xl border-2 p-4 shadow-md md:grid-cols-4">
                    <div class="gap-2">
                        <Combobox2
                            v-model="selectedSupplier"
                            :items="supplier"
                            displayKey="nama"
                            label="Supplier"
                            placeholder="Pilih Supplier"
                            input-id="supplier_id"
                            :readonly="isReadonly"
                        />
                        <div v-if="fakturForm.errors.supplier_id" class="text-sm text-red-600 italic">{{ fakturForm.errors.supplier_id }}</div>
                    </div>
                    <div class="gap-2">
                        <Label class="pb-2" for="faktur">No. Faktur</Label>
                        <Input
                            v-model="fakturForm.nomor_faktur"
                            name="faktur"
                            id="faktur"
                            autocomplete="off"
                            placeholder="Masukkan No. Faktur"
                            type="text"
                            class="dark:border-gray-400 dark:bg-gray-800"
                            :readonly="isReadonly"
                        />
                        <div v-if="fakturForm.errors.nomor_faktur" class="text-sm text-red-600 italic">{{ fakturForm.errors.nomor_faktur }}</div>
                    </div>
                    <div class="gap-2">
                        <Label class="pb-2" for="21">Tanggal Faktur</Label>
                        <input id="21" class="hidden" />
                        <VueDatePicker
                            v-model="tglfaktur"
                            text-input
                            input-class="text-sm"
                            model-type="yyyy-MM-dd"
                            :format-locale="id"
                            format="dd/MM/yyyy"
                            week-start="0"
                            placeholder="Masukkan Tanggal Faktur"
                            :enable-time-picker="false"
                            :ui="{
                                input: 'text-foreground placeholder:text-muted-foreground dark:border-gray-400 dark:bg-gray-800 border-input flex h-9 w-full min-w-0 rounded-lg border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]',
                            }"
                            :readonly="isReadonly"
                        />
                        <div v-if="fakturForm.errors.tanggal_faktur" class="text-sm text-red-600 italic">{{ fakturForm.errors.tanggal_faktur }}</div>
                    </div>
                    <div class="gap-2">
                        <Label class="pb-2" for="tmp">Tanggal Jatuh Tempo</Label>
                        <input id="tmp" class="hidden" />
                        <VueDatePicker
                            v-model="tgltempo"
                            text-input
                            input-class="text-sm"
                            model-type="yyyy-MM-dd"
                            :format-locale="id"
                            format="dd/MM/yyyy"
                            week-start="0"
                            placeholder="Masukkan Tanggal Tempo"
                            :enable-time-picker="false"
                            :ui="{
                                input: 'text-foreground placeholder:text-muted-foreground dark:border-gray-400 dark:bg-gray-800 border-input flex h-9 w-full min-w-0 rounded-lg border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]',
                            }"
                            :readonly="isReadonly"
                        />
                        <div v-if="fakturForm.errors.tanggal_jatuh_tempo" class="text-sm text-red-600 italic">
                            {{ fakturForm.errors.tanggal_jatuh_tempo }}
                        </div>
                    </div>
                    <div class="gap-2">
                        <Label class="pb-2" for="ppn">PPN (%)</Label>
                        <Input
                            v-model="fakturForm.persen_ppn"
                            name="faktur"
                            id="ppn"
                            autocomplete="off"
                            type="number"
                            placeholder="Masukkan Ppn"
                            class="dark:border-gray-400 dark:bg-gray-800"
                            :readonly="isReadonly"
                        />
                        <div v-if="fakturForm.errors.persen_ppn" class="text-sm text-red-600 italic">{{ fakturForm.errors.persen_ppn }}</div>
                    </div>
                    <div class="gap-2">
                        <Label class="pb-2" for="disk">Diskon (%)</Label>
                        <Input
                            v-model="fakturForm.diskon_persen"
                            name="faktur"
                            id="disk"
                            autocomplete="off"
                            type="number"
                            placeholder="Masukkan Diskon"
                            class="dark:border-gray-400 dark:bg-gray-800"
                            :readonly="isReadonly"
                        />
                        <div v-if="fakturForm.errors.diskon_persen" class="text-sm text-red-600 italic">{{ fakturForm.errors.diskon_persen }}</div>
                    </div>
                    <div class="flex gap-2">
                        <div>
                            <TooltipProvider>
                                <TooltipRoot>
                                    <TooltipTrigger>
                                        <Button
                                            :disabled="isReadonly"
                                            type="submit"
                                            class="inline-flex cursor-pointer items-center rounded-lg bg-amber-500 px-2 py-2 text-white hover:bg-amber-400"
                                        >
                                            <Download class="h-5 w-5" />
                                        </Button>
                                    </TooltipTrigger>
                                    <TooltipPortal>
                                        <TooltipContent
                                            side="top"
                                            class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 rounded-lg bg-amber-500 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                            :side-offset="5"
                                        >
                                            Gunakan Faktur
                                            <TooltipArrow class="fill-amber-500" :width="12" :height="6" />
                                        </TooltipContent>
                                    </TooltipPortal>
                                </TooltipRoot>
                            </TooltipProvider>
                        </div>
                        <div>
                            <TooltipProvider>
                                <TooltipRoot>
                                    <TooltipTrigger>
                                        <Button
                                            :disabled="isReadonly"
                                            @click.prevent="resetFaktur"
                                            class="inline-flex cursor-pointer items-center rounded-lg bg-red-700 px-2 py-2 text-white hover:bg-red-800"
                                        >
                                            <Eraser class="h-5 w-5" />
                                        </Button>
                                    </TooltipTrigger>
                                    <TooltipPortal>
                                        <TooltipContent
                                            side="top"
                                            class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 rounded-lg bg-red-800 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                            :side-offset="5"
                                        >
                                            Batal
                                            <TooltipArrow class="fill-red-800" :width="12" :height="6" />
                                        </TooltipContent>
                                    </TooltipPortal>
                                </TooltipRoot>
                            </TooltipProvider>
                        </div>
                        <div>
                            <TooltipProvider>
                                <TooltipRoot>
                                    <TooltipTrigger>
                                        <Button
                                            @click.prevent="resetFaktur"
                                            class="inline-flex cursor-pointer items-center bg-gray-600 text-white hover:bg-gray-500"
                                            ><History class="h-6 w-6" />
                                        </Button>
                                    </TooltipTrigger>
                                    <TooltipPortal>
                                        <TooltipContent
                                            side="top"
                                            class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 rounded-lg bg-gray-500 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                            :side-offset="5"
                                        >
                                            Riwayat
                                            <TooltipArrow class="fill-gray-500" :width="12" :height="6" />
                                        </TooltipContent>
                                    </TooltipPortal>
                                </TooltipRoot>
                            </TooltipProvider>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Dialog Tambah -->
            <Dialog v-model:open="addOpen">
                <DialogContent
                    class="max-h-[90vh] overflow-y-auto sm:max-w-[450px] md:max-w-[700px] md:overflow-y-visible"
                    @interact-outside.prevent
                    @escape-key-down.prevent
                >
                    <DialogHeader>
                        <DialogTitle>Tambah Stok Awal</DialogTitle>
                        <DialogDescription> Lengkapi semua kolom, lalu klik Simpan </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="tambahDetail">
                        <div class="grid grid-cols-1 gap-2 py-3 md:grid-cols-2">
                            <div class="gap-2">
                                <Combobox2
                                    v-model="selectedBarang"
                                    :items="barangOptions"
                                    displayKey="nama"
                                    label="Nama Barang"
                                    placeholder="Pilih Barang"
                                    input-id="barang_id"
                                />
                                <div v-if="detailForm.errors.barang_id" class="text-sm text-red-600 italic">
                                    {{ detailForm.errors.barang_id }}
                                </div>
                            </div>
                            <div class="gap-2">
                                <Label class="pb-2" for="nobatch">No. Batch</Label>
                                <Input
                                    v-model="detailForm.no_batch"
                                    id="nobatch"
                                    autocomplete="off"
                                    placeholder="Masukkan No. Batch"
                                    type="text"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="detailForm.errors.no_batch" class="text-sm text-red-600 italic">
                                    {{ detailForm.errors.no_batch }}
                                </div>
                            </div>
                            <div class="gap-2">
                                <Label class="pb-2" for="221">Expired</Label>
                                <input id="221" class="hidden" />
                                <VueDatePicker
                                    :ui="{
                                        input: 'text-foreground placeholder:text-muted-foreground dark:border-gray-400 dark:bg-gray-800 border-input flex h-9 w-full min-w-0 rounded-lg border bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 md:text-sm focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]',
                                    }"
                                    v-model="tglexd"
                                    text-input
                                    model-type="yyyy-MM-dd"
                                    :format-locale="id"
                                    format="dd/MM/yyyy"
                                    week-start="0"
                                    placeholder="Masukkan Expired"
                                    :enable-time-picker="false"
                                />
                                <div v-if="detailForm.errors.expired" class="text-sm text-red-600 italic">
                                    {{ detailForm.errors.expired }}
                                </div>
                            </div>
                            <div class="gap-2">
                                <Combobox2
                                    v-model="selectedProdusen"
                                    :items="produsen"
                                    displayKey="nama"
                                    label="Produsen"
                                    placeholder="Pilih Produsen"
                                    input-id="produsen_id"
                                />
                                <div v-if="detailForm.errors.produsen_id" class="text-sm text-red-600 italic">
                                    {{ detailForm.errors.produsen_id }}
                                </div>
                            </div>
                            <div class="gap-2">
                                <Combobox2
                                    v-model="selectedSatuan"
                                    :items="satuanOptions"
                                    displayKey="nama"
                                    label="Satuan"
                                    placeholder="Pilih Satuan"
                                    input-id="satuan_id"
                                />
                                <div v-if="detailForm.errors.satuan_id" class="text-sm text-red-600 italic">
                                    {{ detailForm.errors.satuan_id }}
                                </div>
                            </div>
                            <div class="gap-2">
                                <Label class="pb-2" for="jumlah">Jumlah</Label>
                                <Input
                                    v-model="detailForm.jumlah"
                                    id="jumlah"
                                    autocomplete="off"
                                    type="number"
                                    placeholder="Masukkan Jumlah"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="detailForm.errors.jumlah" class="text-sm text-red-600 italic">
                                    {{ detailForm.errors.jumlah }}
                                </div>
                            </div>
                            <div class="gap-2">
                                <Label class="pb-2" for="harga">Harga</Label>
                                <Input
                                    v-model="detailForm.harga_satuan"
                                    id="harga"
                                    autocomplete="off"
                                    type="number"
                                    placeholder="Masukkan Harga"
                                    class="dark:border-gray-400 dark:bg-gray-800"
                                />
                                <div v-if="detailForm.errors.harga_satuan" class="text-sm text-red-600 italic">
                                    {{ detailForm.errors.harga_satuan }}
                                </div>
                            </div>
                        </div>

                        <DialogFooter class="pt-4">
                            <DialogClose as-child>
                                <Button @click.prevent="resettambahDetail" type="button" class="cursor-pointer bg-red-700 hover:bg-red-800">
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" class="cursor-pointer bg-blue-600 hover:bg-blue-700">Tambah</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            <!-- Akhir Form Dialog -->

            <div class="flex items-center justify-center rounded-xl border-2 p-2 shadow-md">
                <div class="gap-2">
                    <TooltipProvider>
                        <TooltipRoot>
                            <TooltipTrigger>
                                <Button
                                    :disabled="!isReadonly"
                                    class="inline-flex cursor-pointer items-center bg-indigo-600 text-white hover:bg-indigo-700"
                                    @click="openAdd"
                                    ><Plus class="h-6 w-6" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipPortal>
                                <TooltipContent
                                    side="top"
                                    class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 rounded-lg bg-indigo-700 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                    :side-offset="5"
                                >
                                    Tambah Barang
                                    <TooltipArrow class="fill-indigo-700" :width="12" :height="6" />
                                </TooltipContent>
                            </TooltipPortal>
                        </TooltipRoot>
                    </TooltipProvider>
                    <TooltipProvider>
                        <TooltipRoot>
                            <TooltipTrigger>
                                <Button
                                    @click="finalSimpan"
                                    :disabled="!isReadonly || draftDetails?.length === 0"
                                    class="ms-2 inline-flex cursor-pointer items-center bg-green-600 text-white hover:bg-green-700"
                                    ><SaveAll class="h-6 w-6" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipPortal>
                                <TooltipContent
                                    side="top"
                                    class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 ms-2 rounded-lg bg-green-700 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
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
                                    :disabled="!isReadonly"
                                    @click="showResetDialog = true"
                                    class="ms-2 inline-flex cursor-pointer items-center bg-red-700 text-white hover:bg-red-800"
                                    ><Trash2 class="h-6 w-6" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipPortal>
                                <TooltipContent
                                    side="top"
                                    class="data-[state=delayed-open]:data-[side=top]:animate-slideDownAndFade data-[state=delayed-open]:data-[side=right]:animate-slideLeftAndFade data-[state=delayed-open]:data-[side=left]:animate-slideRightAndFade data-[state=delayed-open]:data-[side=bottom]:animate-slideUpAndFade text-grass11 ms-2 rounded-lg bg-red-800 px-[15px] py-[10px] text-sm leading-none text-white shadow-sm will-change-[transform,opacity] select-none"
                                    :side-offset="5"
                                >
                                    Hapus Semua
                                    <TooltipArrow class="fill-red-800" :width="12" :height="6" />
                                </TooltipContent>
                            </TooltipPortal>
                        </TooltipRoot>
                    </TooltipProvider>
                </div>
            </div>
            <div class="flex max-h-[65vh] overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                <Table>
                    <TableHeader>
                        <TableRow class="bg-gray-200 hover:bg-gray-300">
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-center text-sm font-bold text-black"
                                >No.</TableHead
                            >
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-start text-sm font-bold text-black"
                                >Nama Barang</TableHead
                            >
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">No. Batch</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Exp</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Produsen</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Satuan</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Jumlah</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Jumlah Dasar</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Harga Satuan</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Harga Dasar</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Harga Total</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Diskon</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Sub Total</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">PPN</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black">Total</TableHead>
                            <TableHead class="sticky top-0 border-b border-gray-300 bg-gray-200 text-sm font-bold text-black"
                                >Total Per Dasar</TableHead
                            >
                            <TableHead class="sticky top-0 right-0 z-20 border-b border-gray-300 bg-gray-200 text-center text-sm font-bold text-black"
                                >Aksi</TableHead
                            >
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-if="!draftDetails || draftDetails.length === 0"
                            class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                        >
                            <TableCell colspan="17" class="w-full justify-center py-4 text-center text-gray-500">Tidak Ada Data</TableCell>
                        </TableRow>
                        <TableRow v-else v-for="(item, index) in draftDetails" :key="index" class="dark:border-gray-300 dark:bg-gray-800">
                            <TableCell class="text-center">{{ index + 1 }}</TableCell>
                            <TableCell>{{ item.barang_nama }}</TableCell>
                            <TableCell>{{ item.no_batch }}</TableCell>
                            <TableCell>{{ formatTanggal(item.expired) }}</TableCell>
                            <TableCell>{{ item.produsen_nama }}</TableCell>
                            <TableCell>{{ item.satuan_nama }}</TableCell>
                            <TableCell>{{ item.jumlah }}</TableCell>
                            <TableCell>{{ formatAngka(item.jumlah_dasar) }}</TableCell>
                            <TableCell>{{ formatAngka(item.harga_satuan) }}</TableCell>
                            <TableCell>{{ formatAngka(item.harga_per_dasar) }}</TableCell>
                            <TableCell>{{ formatAngka(item.total) }}</TableCell>
                            <TableCell>{{ formatAngka(item.diskon_nominal) }}</TableCell>
                            <TableCell>{{ formatAngka(item.subtotal) }}</TableCell>
                            <TableCell>{{ formatAngka(item.ppn_nominal) }}</TableCell>
                            <TableCell>{{ formatAngka(item.grandtotalsemua) }}</TableCell>
                            <TableCell>{{ formatAngka(item.grandtotaldasar) }}</TableCell>
                            <TableCell class="sticky right-0 flex justify-center bg-white px-1 dark:border-gray-300 dark:bg-gray-800">
                                <div class="flex gap-1">
                                    <button
                                        @click="hapusDetail(index)"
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
            <div class="flex flex-col items-end">
                <div class="flex items-center gap-2">
                    <label for="ttl2" class="text-sm">Total</label>
                    <input
                        id="ttl2"
                        type="text"
                        :value="formatAngka(grandtotal ?? 0)"
                        readonly
                        class="w-40 px-2 text-end text-sm focus:ring-0 focus:outline-none dark:bg-gray-800"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <label for="subdisk" class="text-sm">Diskon</label>
                    <input
                        id="subdisk"
                        type="text"
                        :value="formatAngka(granddiskon ?? 0)"
                        readonly
                        class="w-40 px-2 text-end text-sm focus:ring-0 focus:outline-none dark:bg-gray-800"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <label for="subttl" class="text-sm">Sub Total</label>
                    <input
                        id="subttl"
                        type="text"
                        :value="formatAngka(grandsubtotal ?? 0)"
                        readonly
                        class="w-40 px-2 text-end text-sm focus:ring-0 focus:outline-none dark:bg-gray-800"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <label for="ppn2" class="text-sm">PPN</label>
                    <input
                        id="ppn2"
                        type="text"
                        :value="formatAngka(grandtotalPpn ?? 0)"
                        readonly
                        class="w-40 px-2 text-end text-sm focus:ring-0 focus:outline-none dark:bg-gray-800"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <label for="grandttl" class="text-sm font-semibold">Grand Total</label>
                    <input
                        id="grandttl"
                        type="text"
                        :value="formatAngka(grandtotalfinal ?? 0)"
                        readonly
                        class="w-40 px-2 text-end text-sm font-bold focus:ring-0 focus:outline-none dark:bg-gray-800"
                    />
                </div>
            </div>
        </div>
        <Dialog v-model:open="showResetDialog">
            <DialogContent class="sm:max-w-md" @interact-outside.prevent>
                <DialogHeader>
                    <DialogTitle>Konfirmasi Hapus</DialogTitle>
                    <DialogDescription class="text-black dark:text-white">Yakin ingin reset semua data faktur dan barang? </DialogDescription>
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
    </AppLayout>
</template>
