<script setup>
import { ref, shallowRef, watch, nextTick, onBeforeUnmount } from 'vue';
import * as pdfjs from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

const props = defineProps({ src: { type: String, required: true } });

const kanvas = ref(null);
const dok = shallowRef(null);
const halaman = ref(1);
const gagal = ref(false);
let muat = null;
let gambar = null;

const tampilkan = async () => {
    const d = dok.value;
    if (!d) return;
    gambar?.cancel();
    const page = await d.getPage(halaman.value);
    await nextTick();
    if (d !== dok.value || !kanvas.value) return;

    // Skala tinggi supaya tulisan tetap tajam
    const viewport = page.getViewport({ scale: 2 });
    kanvas.value.width = viewport.width;
    kanvas.value.height = viewport.height;
    gambar = page.render({ canvasContext: kanvas.value.getContext('2d'), viewport });
    gambar.promise.catch(() => {}); // dibatalkan saat pindah halaman
};

watch(() => props.src, async (src) => {
    muat?.destroy();
    dok.value = null;
    halaman.value = 1;
    gagal.value = false;

    // Pakai path saja agar tidak terblokir jika APP_URL berbeda dengan alamat browser
    const tugas = pdfjs.getDocument(new URL(src, window.location.href).pathname);
    muat = tugas;
    try {
        const d = await tugas.promise;
        if (tugas !== muat) return;
        dok.value = d;
        tampilkan();
    } catch {
        if (tugas === muat) gagal.value = true;
    }
}, { immediate: true });

watch(halaman, tampilkan);
onBeforeUnmount(() => muat?.destroy());
</script>

<template>
    <div class="mt-6">
        <p v-if="gagal" class="text-center text-xl">PDF tidak bisa ditampilkan. Gunakan tombol "Unduh file".</p>
        <p v-else-if="!dok" class="text-center text-xl">Membuka materi...</p>

        <template v-else>
            <div class="lembar">
                <canvas ref="kanvas" class="block w-full"></canvas>
            </div>

            <div class="mt-5 flex items-center justify-center gap-4 text-lg">
                <button type="button" class="tombol" :disabled="halaman <= 1" @click="halaman--">Sebelumnya</button>
                <span>Halaman {{ halaman }} dari {{ dok.numPages }}</span>
                <button type="button" class="tombol" :disabled="halaman >= dok.numPages" @click="halaman++">Berikutnya</button>
            </div>
        </template>
    </div>
</template>

<style scoped>
.lembar {
    position: relative;
    max-width: 46rem;
    margin: 0 auto;
    padding: 0.5rem;
    background: #fff;
    box-shadow: 0 8px 18px rgb(0 0 0 / 0.4);
}

/* Selotip penempel kertas */
.lembar::before {
    content: '';
    position: absolute;
    top: -0.7rem;
    left: 50%;
    width: 7rem;
    height: 1.4rem;
    transform: translateX(-50%) rotate(-2deg);
    background: rgb(246 226 122 / 0.85);
}

.tombol {
    border: 2px dashed #f4f7f2;
    border-radius: 0.5rem;
    padding: 0.25rem 0.75rem;
}

.tombol:disabled {
    opacity: 0.35;
}
</style>
