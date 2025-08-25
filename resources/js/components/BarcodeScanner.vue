<script setup>
import { Html5Qrcode } from 'html5-qrcode';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const emit = defineEmits(['scanned']);
let scanner = null;
const isScanning = ref(false);

onMounted(async () => {
    const readerId = 'reader';
    scanner = new Html5Qrcode(readerId);

    try {
        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: 250 },
            async (decodedText) => {
                if (!isScanning.value) return;
                isScanning.value = false;
                emit('scanned', decodedText);

                await scanner.stop();
                await scanner.clear();
            },
            (errorMessage) => {
                // Optional: handle decode errors here
            },
        );

        isScanning.value = true;
    } catch (err) {
        console.error('Scanner start error:', err);
    }
});

onBeforeUnmount(async () => {
    if (scanner && isScanning.value) {
        try {
            await scanner.stop();
            await scanner.clear();
        } catch (err) {
            console.warn('Scanner cleanup failed:', err);
        }
    }
});
</script>

<template>
    <div id="reader" class="h-60 w-full rounded bg-black" />
</template>

<style scoped>
/* Scoped atau global */
#reader,
#reader video {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover;
    border-radius: 0.5rem;
    position: relative !important;
    z-index: 10;
}
</style>
