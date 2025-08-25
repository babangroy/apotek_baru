<script setup lang="ts">
import BarcodeScanner from '@/components/BarcodeScanner.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import Input from '@/components/ui/input/Input.vue';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { ScanBarcode, Trash } from 'lucide-vue-next';
import { ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Penjualan',
        href: '/penjualan',
    },
];
//Barcode Scanner
const scannerOpen = ref(false);
const hasilBarcode = ref('');
const handleScanned = (barcode: string) => {
    scannerOpen.value = false;
    hasilBarcode.value = barcode;
};
</script>

<template>
    <Head title="Penjualan" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div>
                <h1 class="text-xl font-bold">Penjualan</h1>
            </div>
            <div class="flex flex-col gap-2">
                <Label for="barang">Nama Barang/Barcode</Label>
                <div class="flex gap-2">
                    <Input v-model="hasilBarcode" id="barang" class="w-full md:w-100"></Input>
                    <button
                        @click.prevent="scannerOpen = true"
                        class="block h-9 transform cursor-pointer rounded bg-yellow-500 px-2 text-white transition duration-200 hover:bg-yellow-600 md:hidden"
                    >
                        <ScanBarcode />
                    </button>
                </div>
            </div>
            <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                <Table>
                    <TableHeader>
                        <TableRow class="bg-gray-200 hover:bg-gray-300">
                            <TableHead class="text-md text-center font-bold text-black"> No. </TableHead>
                            <TableHead class="text-md font-bold text-black">Nama Barang</TableHead>
                            <TableHead class="text-md font-bold text-black">Satuan</TableHead>
                            <TableHead class="text-md font-bold text-black">Jumlah</TableHead>
                            <TableHead class="text-md font-bold text-black">Harga</TableHead>
                            <TableHead class="text-md font-bold text-black">Subtotal</TableHead>
                            <TableHead class="text-md font-bold text-black">Potongan</TableHead>
                            <TableHead class="text-md font-bold text-black">Total</TableHead>
                            <TableHead class="text-md text-center font-bold text-black">Aksi</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow class="dark:border-gray-300 dark:bg-gray-800 dark:hover:bg-gray-700">
                            <TableCell class="text-center">#</TableCell>
                            <TableCell>Paracetamol 500MG</TableCell>
                            <TableCell><Input class="h-8 w-50" value="Strip"></Input></TableCell>
                            <TableCell><Input class="h-8 w-20" value="3" type="number"></Input></TableCell>
                            <TableCell>5000</TableCell>
                            <TableCell>15000</TableCell>
                            <TableCell><Input class="h-8 w-25" value="2000"></Input></TableCell>
                            <TableCell>13000</TableCell>
                            <TableCell class="flex justify-center">
                                <div class="flex gap-1">
                                    <button class="cursor-pointer items-center rounded-lg bg-red-700 px-2 py-2 text-white shadow hover:bg-red-600">
                                        <Trash class="h-4 w-4" />
                                    </button>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>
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
        </div>
    </AppLayout>
</template>
