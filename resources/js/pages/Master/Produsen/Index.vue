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
import { Pencil, Search, Trash, X } from 'lucide-vue-next';
import { nextTick, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Master',
        href: '',
    },
    {
        title: 'Produsen',
        href: '/produsen',
    },
];

const props = defineProps<{
    filters: {
        search?: string;
    };
    produsen: {
        data: Array<{
            id: number;
            nama: string;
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
        route('produsen.index'),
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
        current_page: props.produsen.current_page,
        search: search.value,
    })).post(route('produsen.store'), {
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

const form = useForm<{
    nama: string;
}>({
    nama: '',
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

//Edit
const editOpen = ref(false);

const editForm = useForm<{
    id: number | null;
    nama: string;
}>({
    id: null,
    nama: '',
});

function openEdit(produsen: any) {
    editOpen.value = true;

    editForm.id = produsen.id;
    editForm.nama = produsen.nama;
}

function submitEdit() {
    editForm
        .transform((data) => ({
            ...data,
            current_page: props.produsen.current_page,
            search: search.value,
        }))
        .put(route('produsen.update', editForm.id), {
            onSuccess: () => {
                editOpen.value = false;
            },
        });
}

//Batal Simpan
function closeEdit() {
    editForm.reset();
    editForm.clearErrors();
    editOpen.value = false;
}

// Hapus
const showDeleteDialog = ref(false);
const itemToDelete = ref<{ id: number; nama: string } | null>(null);
const proses = ref(false);

function confirmDelete(produsen: { id: number; nama: string }) {
    itemToDelete.value = produsen;
    showDeleteDialog.value = true;
}

function handleDelete() {
    if (!itemToDelete.value?.id) return;
    proses.value = true;

    router.delete(route('produsen.destroy', itemToDelete.value.id), {
        data: { page: props.produsen.current_page, search: search.value },
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
        onError: () => {
            toast.error('Gagal menghapus Produsen');
        },
        onFinish: () => {
            proses.value = false;
        },
    });
}

//Biar ga auto focus
const inputRef = ref(null);

watch(editOpen, async (val) => {
    if (val) {
        await nextTick();
    }
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="grid items-start gap-4 md:grid-cols-3">
                <div class="rounded-xl border p-4 shadow-md">
                    <div class="flex items-center justify-between pb-2">
                        <h1 class="pb-3 text-xl font-bold">Tambah Produsen</h1>
                    </div>
                    <form @submit.prevent="handleSubmit">
                        <div class="grid gap-4 py-3">
                            <div class="flex flex-col gap-2">
                                <Label for="Nama">Nama Produsen</Label>
                                <Input id="Nama" autocomplete="off" v-model="form.nama" type="text" />
                                <div v-if="form.errors.nama" class="text-sm text-red-600 italic">{{ form.errors.nama }}</div>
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

                <div class="overflow-x-auto rounded-xl border p-4 shadow-md md:col-span-2">
                    <div class="flex flex-col pb-4 md:flex-row md:items-center md:justify-between">
                        <h1 class="text-xl font-bold">Data Produsen</h1>
                        <div class="relative w-full md:w-70">
                            <Input v-model="search" type="text" placeholder="Cari Produsen" class="w-full rounded-lg px-10 py-2 shadow-md" />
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
                                    <TableHead class="text-md font-bold text-black">Nama Produsen</TableHead>
                                    <TableHead class="text-md text-center font-bold text-black">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="(produsen, index) in props.produsen.data"
                                    :key="produsen.id"
                                    class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700"
                                >
                                    <TableCell class="text-center">{{
                                        (props.produsen.current_page - 1) * props.produsen.per_page + index + 1
                                    }}</TableCell>
                                    <TableCell>{{ produsen.nama }}</TableCell>
                                    <TableCell class="flex justify-center">
                                        <div class="flex gap-1">
                                            <button
                                                @click="openEdit(produsen)"
                                                class="inline-flex cursor-pointer items-center rounded-lg bg-yellow-500 px-2 py-2 text-white shadow hover:bg-yellow-400"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </button>
                                            <button
                                                @click="confirmDelete({ id: produsen.id, nama: produsen.nama })"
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
                        <p class="text-sm whitespace-nowrap text-muted-foreground">{{ produsen.data.length }} dari {{ produsen.total }} data</p>
                        <div class="self-center md:absolute md:left-1/2 md:-translate-x-1/2">
                            <PaginationComponent
                                :links="produsen.links"
                                :total="produsen.total"
                                :per-page="produsen.per_page"
                                :current-page="produsen.current_page"
                            />
                        </div>
                    </div>
                </div>
            </div>
            <!-- Dialog form Edit -->
            <Dialog v-model:open="editOpen">
                <DialogContent class="sm:max-w-[450px]" @interact-outside.prevent @escape-key-down.prevent>
                    <DialogHeader>
                        <DialogTitle>Edit Produsen</DialogTitle>
                        <DialogDescription> Lengkapi semua kolom, lalu klik Simpan </DialogDescription>
                    </DialogHeader>

                    <form @submit.prevent="submitEdit">
                        <div class="grid gap-4 py-3">
                            <div class="flex flex-col gap-2">
                                <Label for="Namaedit">Nama produsen</Label>
                                <Input id="Namaedit" ref="inputRef" autocomplete="off" v-model="editForm.nama" tabindex="-1" />
                                <div v-if="editForm.errors.nama" class="text-sm text-red-600 italic">{{ editForm.errors.nama }}</div>
                            </div>
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button
                                    @click="closeEdit"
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
