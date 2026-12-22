<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    tugas: { type: Array, default: () => [] },
});

const bukaId = ref(null);
const cara = ref('file');
const form = useForm({ file: null, link: '', jawaban_teks: '' });
const buka = computed(() => props.tugas.find(t => t.id === bukaId.value));

// Link disimpan sebagai baris "Link: ..." di dalam jawaban teks
const pola = /(?:^|\n)Link: (https?:\/\/\S+)\s*$/;
const linkDari = (t) => t.jawaban_teks?.match(pola)?.[1] ?? '';
const teksDari = (t) => (t.jawaban_teks ?? '').replace(pola, '').trim();

const tab = ref('perlu');
const cari = ref('');
const mapel = ref('');
const batasTampil = ref(15);

const jenis = (t) => t.nilai !== null ? 'dinilai' : t.sudah ? 'dikirim' : t.bisa_kumpul ? 'perlu' : 'lewat';
const daftarTab = [['perlu', 'Perlu dikerjakan'], ['dikirim', 'Dikirim'], ['dinilai', 'Dinilai'], ['lewat', 'Terlewat']];
const jumlah = (k) => props.tugas.filter(t => jenis(t) === k).length;
const daftarMapel = computed(() => [...new Set(props.tugas.map(t => t.mapel))].sort());

// Format dari server: dd-mm-yyyy HH:mm
const waktu = (t) => {
    const [d, m, y, j, mnt] = t.batas.split(/[- :]/).map(Number);
    return new Date(y, m - 1, d, j, mnt);
};
const sisaWaktu = (t) => {
    const jam = (waktu(t) - new Date()) / 36e5;
    if (jam < 0) return { teks: 'Lewat batas', warna: 'text-rose-600' };
    if (jam < 24) return { teks: `${Math.ceil(jam)} jam lagi`, warna: 'text-rose-600' };
    const hari = Math.floor(jam / 24);
    return { teks: `${hari} hari lagi`, warna: hari <= 3 ? 'text-amber-600' : 'text-slate-500' };
};

// Yang perlu dikerjakan: tenggat terdekat di atas. Lainnya: terbaru di atas.
const hasil = computed(() => props.tugas
    .filter(t => jenis(t) === tab.value
        && (!mapel.value || t.mapel === mapel.value)
        && t.judul.toLowerCase().includes(cari.value.toLowerCase()))
    .sort((a, b) => tab.value === 'perlu' ? waktu(a) - waktu(b) : waktu(b) - waktu(a)));

const areaTulis = ref(null);

// Tinggi area tulis selalu kelipatan jarak garis (32px)
const sesuaikan = () => {
    const el = areaTulis.value;
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = `${Math.ceil(el.scrollHeight / 32) * 32}px`;
};
watch([bukaId, cara, () => form.jawaban_teks], sesuaikan, { flush: 'post' });

const pilihan = computed(() => [
    buka.value?.kumpul_file && ['file', 'Unggah file'],
    ['link', 'Kirim link'],
    buka.value?.kumpul_teks && ['teks', 'Tulis jawaban'],
].filter(Boolean));

const bukaTugas = (t) => {
    form.reset();
    form.clearErrors();
    form.link = linkDari(t);
    form.jawaban_teks = teksDari(t);
    cara.value = t.kumpul_file ? 'file' : 'teks';
    usePage().props.flash && (usePage().props.flash.error = null);
    bukaId.value = t.id;
};

const kirim = () => form.post(route('siswa.tugas.kumpul', bukaId.value), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: (page) => {
        if (!page.props.flash?.error) bukaId.value = null;
    },
});
</script>

<template>
    <Head title="Tugas" />

    <GuruLayout>
        <template #title>Tugas</template>

        <div class="mx-auto max-w-4xl">
            <div class="flex gap-1 overflow-x-auto border-b border-slate-200">
                <button v-for="[k, label] in daftarTab" :key="k" type="button" class="whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold" :class="tab === k ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500'" @click="tab = k; batasTampil = 15">
                    {{ label }} ({{ jumlah(k) }})
                </button>
            </div>

            <div class="my-4 flex flex-col gap-3 sm:flex-row">
                <input v-model="cari" type="search" placeholder="Cari judul tugas..." class="flex-1 rounded-lg border-slate-200 text-sm" />
                <select v-model="mapel" class="rounded-lg border-slate-200 text-sm">
                    <option value="">Semua mapel</option>
                    <option v-for="m in daftarMapel" :key="m" :value="m">{{ m }}</option>
                </select>
            </div>

            <ul v-if="hasil.length" class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                <li v-for="t in hasil.slice(0, batasTampil)" :key="t.id">
                    <button type="button" class="flex w-full items-center gap-4 px-4 py-3 text-left hover:bg-indigo-50" @click="bukaTugas(t)">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-800">{{ t.judul }}</span>
                            <span class="block text-xs text-slate-500">{{ t.mapel }}, batas {{ t.batas }}</span>
                        </span>
                        <span v-if="tab === 'perlu'" class="shrink-0 text-xs font-bold" :class="sisaWaktu(t).warna">{{ sisaWaktu(t).teks }}</span>
                        <span v-else-if="tab === 'dinilai'" class="shrink-0 text-lg font-bold text-emerald-600">{{ t.nilai }}</span>
                        <span v-else-if="t.terlambat" class="shrink-0 text-xs font-bold text-amber-600">Terlambat</span>
                    </button>
                </li>
            </ul>
            <p v-else class="rounded-xl border border-dashed border-slate-300 py-12 text-center text-sm text-slate-500">Tidak ada tugas di sini.</p>

            <button v-if="hasil.length > batasTampil" type="button" class="mt-4 w-full text-sm font-semibold text-indigo-700" @click="batasTampil += 15">
                Tampilkan lebih banyak
            </button>
        </div>

        <!-- Panel detail tugas -->
        <div v-if="buka" class="fixed inset-0 z-[60] flex justify-end bg-slate-950/50" tabindex="-1" @click.self="bukaId = null" @keydown.esc="bukaId = null">
            <div class="kertas h-full w-full max-w-lg overflow-y-auto" role="dialog" aria-modal="true" :aria-label="buka.judul">
                <button type="button" class="float-right text-sm font-semibold text-slate-500 underline" @click="bukaId = null">Tutup</button>
                <p class="text-sm font-semibold text-indigo-700">{{ buka.mapel }}, batas {{ buka.batas }}</p>
                <h2 class="text-xl font-bold text-slate-800">{{ buka.judul }}</h2>
                <p v-if="buka.instruksi" class="whitespace-pre-line break-words text-slate-700">{{ buka.instruksi }}</p>
                <a v-if="buka.lampiran_url" :href="buka.lampiran_url" target="_blank" class="inline-block font-semibold text-indigo-700 underline">Buka soal: {{ buka.lampiran_nama }}</a>

                <div v-if="buka.sudah" class="mt-8 text-sm text-slate-700">
                    <p class="font-bold">Jawaban yang sudah dikirim</p>
                    <a v-if="buka.file_url" :href="buka.file_url" target="_blank" class="block text-indigo-700 underline">{{ buka.file_nama }}</a>
                    <a v-if="linkDari(buka)" :href="linkDari(buka)" target="_blank" rel="noopener" class="block break-all text-indigo-700 underline">{{ linkDari(buka) }}</a>
                    <p v-if="teksDari(buka)" class="whitespace-pre-line">{{ teksDari(buka) }}</p>
                </div>

                <div v-if="buka.nilai !== null" class="mt-8 rounded-lg bg-emerald-50 px-4 text-emerald-700">
                    <p class="text-2xl font-bold">{{ buka.nilai }} / {{ buka.nilai_maks }}</p>
                    <p v-if="buka.catatan" class="text-sm">{{ buka.catatan }}</p>
                </div>

                <form v-if="buka.bisa_kumpul" class="mt-8 space-y-8" @submit.prevent="kirim">
                    <div class="flex flex-wrap gap-x-2">
                        <button v-for="[kunci, label] in pilihan" :key="kunci" type="button" class="h-8 rounded-full border px-4 text-sm font-semibold" :class="cara === kunci ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-400 bg-[#fffcf0] text-slate-600'" @click="cara = kunci">
                            {{ label }}
                        </button>
                    </div>

                    <label v-show="cara === 'file'" v-if="buka.kumpul_file" class="flex h-32 cursor-pointer flex-col justify-center rounded-xl border-2 border-dashed border-indigo-300 bg-[#fffcf0] px-4 text-center text-sm text-slate-600">
                        <span class="block font-semibold">{{ form.file?.name ?? 'Pilih file jawaban' }}</span>
                        PDF, Word, atau foto, maksimal 10 MB
                        <input type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="sr-only" @change="form.file = $event.target.files[0]" />
                    </label>
                    <input v-show="cara === 'link'" v-model="form.link" type="text" inputmode="url" placeholder="https://drive.google.com/..." class="garis-link" />
                    <textarea ref="areaTulis" v-show="cara === 'teks'" v-model="form.jawaban_teks" rows="10" placeholder="Tulis jawabanmu di sini..." aria-label="Jawaban" class="tulis"></textarea>

                    <p v-for="(pesan, kunci) in form.errors" :key="kunci" class="text-sm text-rose-600">{{ pesan }}</p>
                    <p v-if="$page.props.flash?.error" class="text-sm text-rose-600">{{ $page.props.flash.error }}</p>

                    <button type="submit" class="w-full rounded-xl h-16 bg-emerald-600 font-bold text-white disabled:opacity-50" :disabled="form.processing">
                        {{ buka.sudah ? 'Kirim ulang jawaban' : 'Kirim jawaban' }}
                    </button>
                </form>
            </div>
        </div>
    </GuruLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Patrick+Hand&display=swap');

/* Kertas bergaris dengan margin merah. Jarak garis 2rem. */
.kertas {
    padding: 2rem 1.25rem 2rem 3.5rem;
    line-height: 2rem;
    box-shadow: 0 12px 30px rgb(0 0 0 / 0.35);
    background:
        linear-gradient(90deg, transparent 2.5rem, #f1a1a1 2.5rem, #f1a1a1 calc(2.5rem + 2px), transparent calc(2.5rem + 2px)),
        repeating-linear-gradient(#fffcf0 0, #fffcf0 calc(2rem - 1px), #cfe0f3 calc(2rem - 1px), #cfe0f3 2rem);
    background-attachment: local;
}

/* Area tulis: tanpa kotak, garisnya ikut bergulir bersama tulisan */
.tulis,
.garis-link {
    display: block;
    width: 100%;
    border: 0;
    padding: 0 0.25rem;
    background-color: transparent;
    font-family: 'Patrick Hand', 'Comic Sans MS', cursive;
    font-size: 1.25rem;
    line-height: 2rem;
    color: #1e3a8a;
}

/* Semua teks menempati tinggi satu garis */
.kertas * {
    line-height: 2rem;
}

.tulis {
    min-height: 16rem;
    resize: none;
    overflow: hidden;
}

.garis-link {
    height: 2rem;
}

.tulis:focus,
.garis-link:focus {
    box-shadow: -3px 0 0 #4f46e5;
    outline: none;
}
</style>
