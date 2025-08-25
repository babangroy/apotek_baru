<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PaginationComponent from '@/components/ui/pagination/PaginationComponent.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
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
        title: 'Supplier',
        href: '/supplier',
    },
];

//Props
const props = defineProps<{
    filters: {
        search?: string;
    };
    supplier: {
        data: Array<{
            id: number;
            nama: string;
            alamat: string;
            no_hp: string;
        }>;
        current_page: number;
        per_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
}>();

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
        route('supplier.index'),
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

//Simpan
function handleSubmit() {
    form.transform((data) => ({
        ...data,
        current_page: props.supplier.current_page,
        search: search.value,
    })).post(route('supplier.store'), {
        onSuccess: () => {
            form.reset();
        },
    });
}

//Batal Simpan
function handleCancel() {
    form.reset();
    form.clearErrors();
}

//Form Simpan
const form = useForm<{
    nama: string;
    alamat: string;
    no_hp: string;
}>({
    nama: '',
    alamat: '',
    no_hp: '',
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

//Form Edit
const editOpen = ref(false);

const editForm = useForm<{
    id: number | null;
    nama: string;
    alamat: string;
    no_hp: string;
}>({
    id: null,
    nama: '',
    alamat: '',
    no_hp: '',
});

//Buka Dialog Edit
function openEdit(supplier: any) {
    editOpen.value = true;

    editForm.id = supplier.id;
    editForm.nama = supplier.nama;
    editForm.alamat = supplier.alamat;
    editForm.no_hp = supplier.no_hp;
}

//Kirim Edit
function submitEdit() {
    editForm
        .transform((data) => ({
            ...data,
            current_page: props.supplier.current_page,
            search: search.value,
        }))
        .put(route('supplier.update', editForm.id), {
            onSuccess: () => {
                editOpen.value = false;
            },
        });
}

//Tutup Dialog Edit
function closeDialog() {
    editForm.reset();
    editForm.clearErrors();
    editOpen.value = false;
}

// Hapus
const showDeleteDialog = ref(false);
const itemToDelete = ref<{ id: number; nama: string } | null>(null);
const proses = ref(false);

function confirmDelete(supplier: { id: number; nama: string }) {
    itemToDelete.value = supplier;
    showDeleteDialog.value = true;
}

function handleDelete() {
    if (!itemToDelete.value?.id) return;
    proses.value = true;

    router.delete(route('supplier.destroy', itemToDelete.value.id), {
        data: { page: props.supplier.current_page, search: search.value },
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
        onError: () => {
            toast.error('Gagal menghapus supplier');
        },
        onFinish: () => {
            proses.value = false;
        },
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
                        <h1 class="pb-3 text-xl font-bold">Tambah Supplier</h1>
                    </div>
                    <!-- Form Simpan -->
                    <form @submit.prevent="handleSubmit">
                        <div class="grid gap-4 py-2">
                            <div class="flex flex-col gap-2">
                                <Label for="Nama">Nama Supplier</Label>
                                <Input id="Nama" autocomplete="off" v-model="form.nama" placeholder="Masukkan nama" type="text" />
                                <div v-if="form.errors.nama" class="text-sm text-red-600 italic">{{ form.errors.nama }}</div>
                            </div>
                        </div>
                        <div class="grid gap-4 py-2">
                            <div class="flex flex-col gap-2">
                                <Label for="alamat">Alamat</Label>
                                <Textarea class="static" id="alamat" autocomplete="off" v-model="form.alamat" placeholder="Masukkan alamat lengkap" />
                                <div v-if="form.errors.alamat" class="text-sm text-red-600 italic">{{ form.errors.alamat }}</div>
                            </div>
                        </div>
                        <div class="grid gap-4 py-2">
                            <div class="flex flex-col gap-2">
                                <Label for="hp">No. Hp</Label>
                                <Input
                                    id="hp"
                                    autocomplete="off"
                                    v-model="form.no_hp"
                                    placeholder="Masukkan No. Hp"
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                />

                                <div v-if="form.errors.no_hp" class="text-sm text-red-600 italic">{{ form.errors.no_hp }}</div>
                            </div>
                        </div>
                        <div class="space-x-3 pt-4">
                            <Button
                                type="button"
                                :disabled="form.processing"
                                class="cursor-pointer bg-red-700 hover:bg-red-800"
                                @click.prevent="handleCancel"
                            >
                                Batal
                            </Button>
                            <Button type="submit" :disabled="form.processing" class="cursor-pointer bg-indigo-600 hover:bg-indigo-700">Simpan</Button>
                        </div>
                    </form>
                </div>
                <!-- Akhir Form Simpan -->

                <div class="overflow-x-auto rounded-xl border p-4 shadow-md md:col-span-2">
                    <div class="flex flex-col pb-4 md:flex-row md:items-center md:justify-between">
                        <h1 class="text-xl font-bold">Data Supplier</h1>
                        <div class="relative w-full md:w-70">
                            <Input v-model="search" type="text" placeholder="Cari Supplier" class="w-full px-10 py-2 shadow-md" />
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
                                    <TableHead class="text-md font-bold text-black">Nama Supplier</TableHead>
                                    <TableHead class="text-md font-bold text-black">Alamat</TableHead>
                                    <TableHead class="text-md font-bold text-black">No Hp</TableHead>
                                    <TableHead class="text-md sticky right-0 z-10 text-center font-bold text-black">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(supplier, index) in props.supplier.data"
                                    :key="supplier.id"
                                    class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                                >
                                    <TableCell class="text-center">{{
                                        (props.supplier.current_page - 1) * props.supplier.per_page + index + 1
                                    }}</TableCell>
                                    <TableCell>{{ supplier.nama }}</TableCell>
                                    <TableCell>{{ supplier.alamat }}</TableCell>
                                    <TableCell>{{ supplier.no_hp }}</TableCell>
                                    <TableCell class="sticky right-0 z-10 flex justify-center bg-white dark:border-gray-300 dark:bg-gray-800">
                                        <div class="flex gap-1">
                                            <button
                                                @click="openEdit(supplier)"
                                                class="inline-flex cursor-pointer items-center rounded-lg bg-yellow-500 px-2 py-2 text-white shadow hover:bg-yellow-400"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </button>
                                            <button
                                                @click="confirmDelete({ id: supplier.id, nama: supplier.nama })"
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
                        <p class="text-sm whitespace-nowrap text-muted-foreground">{{ supplier.data.length }} dari {{ supplier.total }} data</p>
                        <div class="self-center md:absolute md:left-1/2 md:-translate-x-1/2">
                            <PaginationComponent
                                :links="supplier.links"
                                :total="supplier.total"
                                :per-page="supplier.per_page"
                                :current-page="supplier.current_page"
                            />
                        </div>
                    </div>
                </div>
            </div>
            <!-- Dialog Edit -->
            <Dialog v-model:open="editOpen">
                <DialogContent class="sm:max-w-[450px]" @interact-outside.prevent @escape-key-down.prevent>
                    <DialogHeader>
                        <DialogTitle>Edit Supplier</DialogTitle>
                        <DialogDescription> Lengkapi semua kolom, lalu klik Simpan </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submitEdit">
                        <div class="grid gap-4 py-2">
                            <div class="flex flex-col gap-2">
                                <Label for="Namaedit">Nama Supplier</Label>
                                <Input id="Namaedit" autocomplete="off" v-model="editForm.nama" tabindex="-1" />
                                <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div>
                            </div>
                        </div>
                        <div class="grid gap-4 py-2">
                            <div class="flex flex-col gap-2">
                                <Label for="alamatedit">Alamat</Label>
                                <Textarea id="alamatedit" autocomplete="off" v-model="editForm.alamat" tabindex="-1" />
                                <div v-if="editForm.errors.alamat" class="text-sm text-red-600 italic">{{ editForm.errors.alamat }}</div>
                            </div>
                        </div>
                        <div class="grid gap-4 py-2">
                            <div class="flex flex-col gap-2">
                                <Label for="hpedit">No. Hp</Label>
                                <Input id="hpedit" autocomplete="off" v-model="editForm.no_hp" tabindex="-1" />
                                <div v-if="editForm.errors.no_hp" class="text-sm text-red-600 italic">{{ editForm.errors.no_hp }}</div>
                            </div>
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button
                                    @click="closeDialog"
                                    type="button"
                                    :disabled="editForm.processing"
                                    class="cursor-pointer bg-red-700 hover:bg-red-800"
                                >
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" :disabled="editForm.processing" class="cursor-pointer bg-indigo-600 hover:bg-indigo-700"
                                >Simpan</Button
                            >
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            <!-- Akhir Dialog Edit -->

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
