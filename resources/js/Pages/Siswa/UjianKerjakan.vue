<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    ujian: Object,
    soal: Array,
    sisaDetik: Number,
    jumlahPindah: Number,
});

const daftar = reactive(props.soal.map(s => ({ ...s })));
const nomor = ref(0);
const s = computed(() => daftar[nomor.value]);
const sisa = ref(props.sisaDetik);
const pindah = ref(props.jumlahPindah);
const info = ref('');
const konfirmasi = ref(false);
const mengirim = ref(false);
const terisi = (x) => x.tipe === 'pg' ? !!x.opsi_id : !!x.jawaban_teks.trim();
const belum = computed(() => daftar.filter(x => !terisi(x)).length);
const jam = computed(() => [sisa.value / 3600, (sisa.value % 3600) / 60, sisa.value % 60]
    .map(v => String(Math.floor(v)).padStart(2, '0')).join(':'));

// Simpan otomatis. Essay ditunda sebentar selagi siswa masih mengetik.
const tunda = new Map();
const simpan = async (x) => {
    clearTimeout(tunda.get(x));
    tunda.delete(x);
    try {
        await axios.put(route('siswa.ujian.jawab', props.ujian.id), {
            jawaban_id: x.jawaban_id, opsi_id: x.opsi_id, jawaban_teks: x.jawaban_teks,
        });
        info.value = 'Jawaban tersimpan';
    } catch {
        info.value = 'Gagal menyimpan, mencoba lagi...';
        if (!mengirim.value) tunda.set(x, setTimeout(() => simpan(x), 3000));
    }
};
const ketik = (x) => {
    clearTimeout(tunda.get(x));
    tunda.set(x, setTimeout(() => simpan(x), 800));
};

const kumpulkan = async () => {
    if (mengirim.value) return;
    mengirim.value = true;
    await Promise.all([...tunda.keys()].map(simpan));
    router.post(route('siswa.ujian.selesai', props.ujian.id), {}, { onError: () => (mengirim.value = false) });
};

// Pindah tab atau minimize
let keluarPada = null;
const pantau = async () => {
    if (document.hidden) {
        keluarPada = Date.now();
    } else if (keluarPada && !mengirim.value) {
        const durasi = Math.round((Date.now() - keluarPada) / 1000);
        keluarPada = null;
        const { data } = await axios.post(route('siswa.ujian.pindah', props.ujian.id), { durasi });
        pindah.value = data.jumlah;
        if (data.dikumpulkan) router.visit(route('siswa.ujian.index'));
    }
};

let timer;
const akhir = Date.now() + props.sisaDetik * 1000;
onMounted(() => {
    document.addEventListener('visibilitychange', pantau);
    timer = setInterval(() => {
        sisa.value = Math.max(0, Math.round((akhir - Date.now()) / 1000));
        if (!sisa.value) kumpulkan();
    }, 1000);
});
onBeforeUnmount(() => {
    clearInterval(timer);
    tunda.forEach(clearTimeout);
    document.removeEventListener('visibilitychange', pantau);
});
</script>

<template>
    <Head :title="ujian.judul" />

    <div class="min-h-screen bg-slate-200 pb-10">
        <header class="sticky top-0 z-10 flex items-center justify-between gap-4 bg-slate-900 px-4 py-3 text-white">
            <div class="min-w-0">
                <h1 class="truncate font-bold">{{ ujian.judul }}</h1>
                <p class="text-xs text-slate-300">Pindah tab {{ pindah }} dari batas {{ ujian.batas_pindah }}. {{ info }}</p>
            </div>
            <span class="text-2xl font-bold tabular-nums" :class="sisa < 300 ? 'text-rose-400' : ''">{{ jam }}</span>
        </header>

        <main class="mx-auto max-w-3xl p-4">
            <div class="mb-4 flex flex-wrap gap-2">
                <button v-for="(x, i) in daftar" :key="x.jawaban_id" type="button" class="h-9 w-9 rounded border text-sm font-semibold" :class="[terisi(x) ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-400 bg-white', i === nomor && 'ring-2 ring-indigo-600 ring-offset-2']" @click="nomor = i">
                    {{ i + 1 }}
                </button>
            </div>

            <article v-if="s" class="rounded bg-[#fffcf0] p-6 shadow-lg sm:p-10">
                <p class="text-sm font-semibold text-slate-500">Soal {{ nomor + 1 }} dari {{ daftar.length }}</p>
                <p class="mt-3 whitespace-pre-line break-words text-lg text-slate-800">{{ s.pertanyaan }}</p>

                <div v-if="s.tipe === 'pg'" class="mt-6 space-y-3">
                    <label v-for="(o, i) in s.opsi" :key="o.id" class="flex cursor-pointer gap-3 rounded-lg border p-3" :class="s.opsi_id === o.id ? 'border-indigo-600 bg-indigo-50' : 'border-slate-300'">
                        <input v-model="s.opsi_id" type="radio" :name="'soal' + s.jawaban_id" :value="o.id" class="mt-1" @change="simpan(s)" />
                        <span>{{ String.fromCharCode(65 + i) }}. {{ o.teks }}</span>
                    </label>
                </div>
                <textarea v-else :key="s.jawaban_id" v-model="s.jawaban_teks" rows="10" aria-label="Jawaban" placeholder="Tulis jawabanmu di sini..." class="garis mt-6 w-full border-0 bg-transparent p-0 text-lg text-blue-900 focus:ring-0" @input="ketik(s)"></textarea>

                <div class="mt-8 flex justify-between text-sm font-semibold">
                    <button type="button" class="text-indigo-700 disabled:opacity-30" :disabled="nomor === 0" @click="nomor--">Sebelumnya</button>
                    <button v-if="nomor < daftar.length - 1" type="button" class="text-indigo-700" @click="nomor++">Berikutnya</button>
                    <button v-else type="button" class="rounded-lg bg-emerald-600 px-4 py-2 text-white" @click="konfirmasi = true">Kumpulkan ujian</button>
                </div>
            </article>
        </main>

        <div v-if="konfirmasi" class="fixed inset-0 z-20 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6">
                <h2 class="font-bold">Kumpulkan sekarang?</h2>
                <p class="mt-2 text-sm text-slate-600">{{ belum ? `${belum} soal belum dijawab.` : 'Semua soal sudah dijawab.' }} Jawaban tidak bisa diubah setelah dikumpulkan.</p>
                <div class="mt-5 flex justify-end gap-3 text-sm font-semibold">
                    <button type="button" class="text-slate-500" @click="konfirmasi = false">Periksa lagi</button>
                    <button type="button" class="rounded-lg bg-emerald-600 px-4 py-2 text-white disabled:opacity-50" :disabled="mengirim" @click="kumpulkan">Kumpulkan</button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.garis {
    line-height: 2rem;
    background-image: repeating-linear-gradient(transparent 0, transparent calc(2rem - 1px), #9dbbe0 calc(2rem - 1px), #9dbbe0 2rem);
    background-attachment: local;
}
</style>
