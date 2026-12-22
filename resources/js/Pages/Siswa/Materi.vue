<script setup>
import { ref, computed, nextTick } from 'vue';
import { Head } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import PdfPapan from '@/Components/PdfPapan.vue';

const props = defineProps({
    materi: { type: Array, default: () => [] },
});

const cari = ref('');
const mapel = ref('');
const dipilihId = ref(props.materi[0]?.id ?? null);
const papan = ref(null);

const daftarMapel = computed(() => [...new Set(props.materi.map(m => m.mapel))].sort());

const hasil = computed(() =>
    props.materi.filter(m =>
        (!mapel.value || m.mapel === mapel.value) &&
        m.judul.toLowerCase().includes(cari.value.toLowerCase())
    )
);

// Dikelompokkan per tanggal: satu hari dengan banyak mapel tetap ringkas
const perTanggal = computed(() => {
    const grup = {};
    hasil.value.forEach(m => (grup[m.tanggal] ??= []).push(m));
    return grup;
});

const dipilih = computed(() =>
    hasil.value.find(m => m.id === dipilihId.value) ?? hasil.value[0]
);

const pilih = async (id) => {
    dipilihId.value = id;
    await nextTick();
    // Di HP papan berada di atas daftar, jadi layar digulir ke papan
    if (window.innerWidth < 1024) papan.value?.scrollIntoView({ behavior: 'smooth' });
};
</script>

<template>
    <Head title="Materi" />

    <GuruLayout>
        <template #title>Materi</template>

        <div class="mb-4 flex flex-col gap-3 sm:flex-row">
            <input v-model="cari" type="search" placeholder="Cari materi..." class="flex-1 rounded-xl border-slate-200 text-sm" />
            <select v-model="mapel" class="rounded-xl border-slate-200 text-sm">
                <option value="">Semua mapel</option>
                <option v-for="nama in daftarMapel" :key="nama" :value="nama">{{ nama }}</option>
            </select>
        </div>

        <div v-if="dipilih" class="grid items-start gap-5 lg:grid-cols-[18rem_1fr]">
            <!-- Daftar materi -->
            <nav class="order-2 max-h-[70vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white lg:order-1">
                <div v-for="(daftar, tanggal) in perTanggal" :key="tanggal">
                    <h2 class="sticky top-0 bg-slate-100 px-4 py-2 text-xs font-bold text-slate-600">{{ tanggal }}</h2>
                    <button
                        v-for="m in daftar"
                        :key="m.id"
                        type="button"
                        class="block w-full border-l-4 px-4 py-2 text-left"
                        :class="m.id === dipilih.id ? 'border-emerald-700 bg-emerald-50' : 'border-transparent hover:bg-slate-50'"
                        @click="pilih(m.id)"
                    >
                        <span class="block text-xs font-semibold text-emerald-700">{{ m.mapel }}</span>
                        <span class="block truncate text-sm text-slate-700">{{ m.judul }}</span>
                    </button>
                </div>
            </nav>

            <!-- Papan tulis -->
            <article ref="papan" class="papan order-1 scroll-mt-24 lg:order-2">
                <div class="flex justify-between gap-4 text-lg text-yellow-200">
                    <span>{{ dipilih.mapel }}</span>
                    <span>{{ dipilih.tanggal }}</span>
                </div>

                <h2 class="mt-4 text-center text-3xl underline decoration-wavy underline-offset-8">{{ dipilih.judul }}</h2>

                <p v-if="dipilih.deskripsi" class="mt-6 text-xl text-yellow-100">{{ dipilih.deskripsi }}</p>
                <p v-if="dipilih.isi" class="mt-4 whitespace-pre-line break-words text-xl leading-relaxed">{{ dipilih.isi }}</p>

                <PdfPapan
                    v-if="dipilih.pdf_url || dipilih.tipe === 'pdf'"
                    :src="dipilih.pdf_url || dipilih.file_url"
                />

                <div class="mt-6 flex flex-wrap gap-3">
                    <a v-if="dipilih.url" :href="dipilih.url" target="_blank" rel="noopener" class="kapur">Buka link materi</a>
                    <a v-if="dipilih.pdf_url || dipilih.tipe === 'pdf'" :href="dipilih.pdf_url || dipilih.file_url" target="_blank" class="kapur">Buka layar penuh</a>
                    <a v-if="dipilih.file_url" :href="dipilih.file_url" :download="dipilih.file_nama" class="kapur">Unduh file</a>
                </div>
            </article>
        </div>

        <p v-else class="rounded-2xl border border-dashed border-slate-300 py-12 text-center text-sm text-slate-500">
            Belum ada materi.
        </p>
    </GuruLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Patrick+Hand&display=swap');

/* Papan tulis hijau dengan bingkai kayu */
.papan {
    min-height: 26rem;
    padding: 1.5rem;
    color: #f4f7f2;
    font-family: 'Patrick Hand', 'Comic Sans MS', cursive;
    background: radial-gradient(ellipse at 30% 20%, #2f6450, #1d4535 75%);
    border: 12px solid #8b5a2b;
    border-bottom-width: 22px;
    border-radius: 0.75rem;
    box-shadow: inset 0 0 30px rgb(0 0 0 / 0.45), 0 10px 20px rgb(0 0 0 / 0.18);
}

.kapur {
    border: 2px dashed #f4f7f2;
    border-radius: 0.5rem;
    padding: 0.35rem 1rem;
    font-size: 1.125rem;
}

.kapur:hover,
.kapur:focus-visible {
    background: rgb(255 255 255 / 0.15);
}
</style>
