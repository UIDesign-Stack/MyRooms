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

    <div class="ruang">
        <header class="atas">
            <div class="atas-isi">
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-bold">{{ ujian.judul }}</h1>
                    <p class="text-xs text-indigo-200">Pindah tab {{ pindah }} dari batas {{ ujian.batas_pindah }}. {{ info }}</p>
                </div>
                <div class="jam" :class="{ kritis: sisa < 300 }">
                    <span class="block text-xs">Sisa waktu</span>
                    <span class="block text-2xl font-bold tabular-nums">{{ jam }}</span>
                </div>
            </div>
            <div class="progres"><div :style="{ width: ((daftar.length - belum) / daftar.length * 100) + '%' }"></div></div>
        </header>

        <main class="isi">
            <article v-if="s" :key="s.jawaban_id" class="lembar">
                <div class="kop">
                    <span class="nomor">{{ nomor + 1 }}</span>
                    <div>
                        <p class="font-bold text-slate-800">{{ s.tipe === 'pg' ? 'Pilihan ganda' : 'Essay' }}</p>
                        <p class="text-xs text-slate-500">Soal {{ nomor + 1 }} dari {{ daftar.length }}</p>
                    </div>
                </div>

                <p class="tanya">{{ s.pertanyaan }}</p>

                <div v-if="s.tipe === 'pg'">
                    <label v-for="(o, i) in s.opsi" :key="o.id" class="opsi" :class="{ terpilih: s.opsi_id === o.id }">
                        <input v-model="s.opsi_id" type="radio" :name="'soal' + s.jawaban_id" :value="o.id" class="sr-only" @change="simpan(s)" />
                        <span class="bulat">{{ String.fromCharCode(65 + i) }}</span>
                        <span class="min-w-0 flex-1 break-words">{{ o.teks }}</span>
                        <svg v-if="s.opsi_id === o.id" viewBox="0 0 24 24" class="h-6 w-6 shrink-0" fill="none" stroke="var(--w)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10" /></svg>
                    </label>
                </div>
                <textarea v-else :key="s.jawaban_id" v-model="s.jawaban_teks" rows="10" aria-label="Jawaban" placeholder="Tulis jawabanmu di sini..." class="garis" @input="ketik(s)"></textarea>

                <div class="navigasi">
                    <button type="button" class="tombol" :disabled="nomor === 0" @click="nomor--">Sebelumnya</button>
                    <button v-if="nomor < daftar.length - 1" type="button" class="tombol utama" @click="nomor++">Berikutnya</button>
                    <button v-else type="button" class="tombol kumpul" @click="konfirmasi = true">Kumpulkan ujian</button>
                </div>
            </article>

            <aside class="panel">
                <p class="font-bold text-slate-800">Lembar jawaban</p>
                <p class="text-xs text-slate-500">{{ daftar.length - belum }} dari {{ daftar.length }} soal terjawab</p>
                <p class="semangat">{{ belum === 0 ? 'Semua terisi. Periksa lagi, ya!' : belum <= daftar.length / 2 ? 'Sudah lebih dari separuh, teruskan!' : 'Tenang, kerjakan satu per satu.' }}</p>
                <div class="kisi">
                    <button v-for="(x, i) in daftar" :key="x.jawaban_id" type="button" class="kotak" :class="{ isi_: terisi(x), aktif: i === nomor }" :aria-label="`Soal ${i + 1}${terisi(x) ? ', sudah dijawab' : ''}`" @click="nomor = i">
                        {{ i + 1 }}
                    </button>
                </div>
                <button type="button" class="tombol kumpul w-full" @click="konfirmasi = true">Kumpulkan ujian</button>
            </aside>
        </main>

        <div v-if="konfirmasi" class="fixed inset-0 z-20 flex items-center justify-center bg-slate-950/60 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6">
                <h2 class="font-bold">Kumpulkan sekarang?</h2>
                <p class="mt-2 text-sm text-slate-600">{{ belum ? `${belum} soal belum dijawab.` : 'Semua soal sudah dijawab.' }} Jawaban tidak bisa diubah setelah dikumpulkan.</p>
                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" class="tombol" @click="konfirmasi = false">Periksa lagi</button>
                    <button type="button" class="tombol kumpul" :disabled="mengirim" @click="kumpulkan">Kumpulkan</button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ruang { min-height: 100vh; padding-bottom: 2rem; background: radial-gradient(#c7d2fe 1.5px, transparent 2px) 0 0 / 22px 22px, #eef2ff; }

.atas { position: sticky; top: 0; z-index: 10; color: #fff; background: linear-gradient(120deg, #312e81, #6d28d9); }
.atas-isi { display: flex; align-items: center; justify-content: space-between; gap: 1rem; max-width: 72rem; margin: 0 auto; padding: 0.75rem 1.25rem; }
.jam { padding: 0.25rem 1rem; text-align: center; color: #1e1b4b; background: #fff; border-radius: 0.75rem; }
.jam.kritis { color: #fff; background: #dc2626; }
.progres { height: 5px; background: rgb(255 255 255 / 0.2); }
.progres div { height: 100%; background: #34d399; transition: width 0.3s; }

.isi { display: grid; gap: 1.25rem; max-width: 72rem; margin: 0 auto; padding: 1.25rem; align-items: start; }
@media (min-width: 1024px) {
    .isi { grid-template-columns: minmax(0, 1fr) 19rem; }
    .panel { position: sticky; top: 6rem; }
}

.lembar, .panel { background: #fff; border-radius: 1rem; box-shadow: 0 8px 24px rgb(30 27 75 / 0.1); }
.lembar { padding: 1.5rem 2rem; background: #fffdf5; border-top: 8px solid #4f46e5; }
.panel { padding: 1.25rem; }

.kop { display: flex; align-items: center; gap: 1rem; padding-bottom: 1rem; border-bottom: 2px dashed #cbd5e1; }
.nomor { display: grid; place-items: center; width: 3rem; height: 3rem; font-size: 1.25rem; font-weight: 800; color: #fff; background: #4f46e5; border-radius: 0.75rem; }
.tanya { margin: 1.5rem 0; font-size: 1.25rem; line-height: 1.75; color: #0f172a; white-space: pre-line; overflow-wrap: anywhere; }

/* Pilihan jawaban seperti bulatan lembar jawaban */
.opsi { display: flex; align-items: center; gap: 1rem; margin-bottom: 0.75rem; padding: 0.75rem 1rem; background: #fff; border: 2px solid #e2e8f0; border-radius: 999px; cursor: pointer; }
.opsi:hover, .opsi:focus-within { border-color: #818cf8; }
.opsi.terpilih { background: #eef2ff; border-color: #4f46e5; }
.bulat { display: grid; flex-shrink: 0; place-items: center; width: 2.25rem; height: 2.25rem; font-weight: 700; color: #475569; border: 2px solid #94a3b8; border-radius: 50%; }
.terpilih .bulat { color: #fff; background: #1e1b4b; border-color: #1e1b4b; }

/* Warna berbeda untuk tiap pilihan */
.opsi { --w: #4f46e5; transition: transform 0.15s; }
.opsi:nth-child(2) { --w: #0891b2; }
.opsi:nth-child(3) { --w: #059669; }
.opsi:nth-child(4) { --w: #d97706; }
.opsi:nth-child(5) { --w: #db2777; }
.opsi:hover { transform: translateX(6px); border-color: var(--w); }
.opsi .bulat { color: var(--w); border-color: var(--w); }
.opsi.terpilih { border-color: var(--w); background: color-mix(in srgb, var(--w) 12%, #fff); }
.opsi.terpilih .bulat { color: #fff; background: var(--w); border-color: var(--w); }

.lembar { animation: masuk 0.25s ease-out; }
@keyframes masuk { from { opacity: 0; transform: translateX(16px); } }
@media (prefers-reduced-motion: reduce) { .lembar { animation: none; } }
.semangat { margin-top: 0.75rem; padding: 0.5rem 0.75rem; font-size: 0.75rem; font-weight: 700; color: #92400e; background: #fef3c7; border-radius: 0.625rem; }

.garis { display: block; width: 100%; padding: 0; font-size: 1.125rem; line-height: 2rem; color: #1e3a8a; border: 0; background: repeating-linear-gradient(transparent 0, transparent calc(2rem - 1px), #9dbbe0 calc(2rem - 1px), #9dbbe0 2rem); background-attachment: local; }

.navigasi { display: flex; justify-content: space-between; gap: 1rem; margin-top: 1.5rem; }
.tombol { padding: 0.625rem 1.25rem; font-size: 0.875rem; font-weight: 700; color: #334155; background: #fff; border: 2px solid #cbd5e1; border-radius: 0.75rem; }
.tombol:disabled { opacity: 0.4; }
.tombol.utama { color: #fff; background: #4f46e5; border-color: #4f46e5; }
.tombol.kumpul { color: #fff; background: #059669; border-color: #059669; }

.kisi { display: grid; grid-template-columns: repeat(5, 1fr); gap: 0.5rem; margin: 1rem 0; max-height: 50vh; overflow-y: auto; padding: 3px; }
.kotak { height: 2.5rem; font-size: 0.875rem; font-weight: 700; color: #475569; background: #f1f5f9; border-radius: 0.5rem; }
.kotak.isi_ { color: #fff; background: #059669; }
.kotak.aktif { outline: 3px solid #4f46e5; }
</style>