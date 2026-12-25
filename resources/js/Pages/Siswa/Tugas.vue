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

// Tugas dengan tenggat terdekat, untuk sampul
const terdekat = computed(() => props.tugas.filter(t => jenis(t) === 'perlu').sort((a, b) => waktu(a) - waktu(b))[0]);

// Tiap mapel punya warna tetap agar mudah dikenali
const palet = ['#4f46e5', '#0891b2', '#059669', '#d97706', '#db2777', '#7c3aed'];
const warnaMapel = (nama) => palet[[...nama].reduce((a, c) => a + c.charCodeAt(0), 0) % palet.length];

// Ikon, warna, dan pesan kosong tiap tab
const hias = {
    perlu: { warna: '#f59e0b', ikon: 'M4 20h4L19 9l-4-4L4 16v4zM13 7l4 4', judul: 'Hore, tidak ada tugas!', pesan: 'Belum ada tugas yang perlu dikerjakan.' },
    dikirim: { warna: '#0ea5e9', ikon: 'M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z', judul: 'Belum ada kiriman', pesan: 'Tugas yang sudah kamu kirim akan muncul di sini.' },
    dinilai: { warna: '#10b981', ikon: 'M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2 7.5 14 3 9.6l6.2-.9z', judul: 'Belum ada nilai', pesan: 'Nilai dari guru akan muncul di sini.' },
    lewat: { warna: '#f43f5e', ikon: 'M12 7v5l3 2M12 21a9 9 0 100-18 9 9 0 000 18z', judul: 'Tidak ada yang terlewat', pesan: 'Pertahankan, ya!' },
};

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
            <section class="t-sampul">
                <svg class="t-hias" viewBox="0 0 160 160" aria-hidden="true">
                    <circle cx="80" cy="80" r="74" fill="#fff" opacity="0.12" />
                    <g transform="rotate(8 80 80)">
                        <rect x="42" y="30" width="76" height="100" rx="10" fill="#fff" />
                        <rect x="62" y="22" width="36" height="16" rx="6" fill="#fbbf24" />
                        <path d="M54 60l6 6 10-12M54 84l6 6 10-12" fill="none" stroke="#10b981" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M78 62h28M78 86h28M56 110h50" stroke="#c7d2fe" stroke-width="6" stroke-linecap="round" />
                    </g>
                    <path d="M22 44l4 10 10 4-10 4-4 10-4-10-10-4 10-4z" fill="#fde68a" />
                </svg>
                <p class="text-2xl font-extrabold">{{ jumlah('perlu') ? `${jumlah('perlu')} tugas menunggumu` : 'Semua tugas sudah beres' }}</p>
                <p class="mt-1 text-sm text-indigo-100">
                    {{ terdekat ? `Paling dekat: ${terdekat.judul}, ${sisaWaktu(terdekat).teks}` : 'Tidak ada tenggat yang mendesak.' }}
                </p>

                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <button v-for="[k, label] in daftarTab" :key="k" type="button" class="t-tab" :class="{ aktif: tab === k }" :aria-pressed="tab === k" @click="tab = k; batasTampil = 15">
                        <span class="t-bulat" :style="{ background: hias[k].warna }">
                            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="hias[k].ikon" /></svg>
                        </span>
                        <span class="block text-3xl font-extrabold">{{ jumlah(k) }}</span>
                        <span class="block text-xs font-semibold">{{ label }}</span>
                    </button>
                </div>
            </section>

            <div class="my-4 flex flex-col gap-3 sm:flex-row">
                <input v-model="cari" type="search" placeholder="Cari judul tugas..." class="flex-1 rounded-full border-slate-200 px-5 text-sm" />
                <select v-model="mapel" aria-label="Mata pelajaran" class="rounded-full border-slate-200 text-sm">
                    <option value="">Semua mapel</option>
                    <option v-for="m in daftarMapel" :key="m" :value="m">{{ m }}</option>
                </select>
            </div>

            <ul v-if="hasil.length" class="space-y-3">
                <li v-for="t in hasil.slice(0, batasTampil)" :key="t.id">
                    <button type="button" class="t-baris" :style="{ borderLeftColor: warnaMapel(t.mapel) }" @click="bukaTugas(t)">
                        <span class="t-ikon" :style="{ background: warnaMapel(t.mapel) }">{{ t.mapel.charAt(0) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-bold text-slate-800">{{ t.judul }}</span>
                            <span class="block text-xs font-semibold" :style="{ color: warnaMapel(t.mapel) }">{{ t.mapel }}</span>
                            <span class="block text-xs text-slate-400">Batas {{ t.batas }}</span>
                        </span>
                        <span v-if="tab === 'perlu'" class="t-lencana bg-slate-100" :class="sisaWaktu(t).warna">{{ sisaWaktu(t).teks }}</span>
                        <span v-else-if="tab === 'dinilai'" class="t-lencana bg-emerald-50 text-lg text-emerald-700">{{ t.nilai }}</span>
                        <span v-else-if="tab === 'lewat'" class="t-lencana bg-rose-50 text-rose-600">Terlewat</span>
                        <span v-else class="t-lencana bg-indigo-50 text-indigo-700">{{ t.terlambat ? 'Terlambat' : 'Terkirim' }}</span>
                    </button>
                </li>
            </ul>
            <div v-else class="t-kosong">
                <svg viewBox="0 0 220 160" class="mx-auto h-40" aria-hidden="true">
                    <ellipse cx="110" cy="142" rx="86" ry="10" fill="#e0e7ff" />
                    <rect x="52" y="104" width="116" height="18" rx="4" fill="#4f46e5" />
                    <rect x="62" y="88" width="100" height="16" rx="4" fill="#f59e0b" />
                    <rect x="56" y="122" width="108" height="16" rx="4" fill="#10b981" />
                    <path d="M82 88V46a6 6 0 016-6h40l18 18v30z" fill="#fff" stroke="#a5b4fc" stroke-width="3" stroke-linejoin="round" />
                    <path d="M128 40v18h18" fill="#c7d2fe" />
                    <circle cx="104" cy="62" r="3" fill="#312e81" />
                    <circle cx="124" cy="62" r="3" fill="#312e81" />
                    <path d="M106 72q8 8 16 0" fill="none" stroke="#312e81" stroke-width="3" stroke-linecap="round" />
                    <path d="M40 44l4 9 9 4-9 4-4 9-4-9-9-4 9-4zM184 66l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="#fbbf24" />
                </svg>
                <p class="mt-3 text-lg font-extrabold text-slate-800">{{ cari || mapel ? 'Tugas tidak ditemukan' : hias[tab].judul }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ cari || mapel ? 'Coba ubah pencarian atau mata pelajaran.' : hias[tab].pesan }}</p>
                <button v-if="tab !== 'dinilai' && jumlah('dinilai')" type="button" class="mt-4 rounded-full bg-indigo-600 px-5 py-2 text-sm font-bold text-white" @click="tab = 'dinilai'">
                    Lihat {{ jumlah('dinilai') }} tugas yang sudah dinilai
                </button>
            </div>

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
.t-hias { position: absolute; top: -0.5rem; right: 1rem; width: 8.5rem; height: 8.5rem; }
@media (max-width: 640px) { .t-hias { display: none; } }
.t-bulat { display: grid; float: right; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: 50%; }
.t-kosong { padding: 2rem 1rem; text-align: center; background: #fff; border-radius: 1.25rem; box-shadow: 0 8px 24px rgb(30 27 75 / 0.08); }
.t-sampul { position: relative; overflow: hidden; padding: 1.5rem; color: #fff; background: linear-gradient(120deg, #4338ca, #7c3aed); border-radius: 1.25rem; }
.t-tab { padding: 0.75rem; text-align: left; background: rgb(255 255 255 / 0.15); border-radius: 0.875rem; }
.t-tab:hover { background: rgb(255 255 255 / 0.28); }
.t-tab.aktif { color: #3730a3; background: #fff; box-shadow: 0 8px 18px rgb(0 0 0 / 0.2); }
.t-baris { display: flex; align-items: center; gap: 1rem; width: 100%; padding: 1rem; text-align: left; background: #fff; border-left: 6px solid; border-radius: 0.875rem; box-shadow: 0 4px 14px rgb(30 27 75 / 0.08); transition: transform 0.15s; }
.t-baris:hover { transform: translateX(4px); }
.t-ikon { display: grid; flex-shrink: 0; place-items: center; width: 3rem; height: 3rem; font-size: 1.25rem; font-weight: 800; color: #fff; border-radius: 0.875rem; }
.t-lencana { flex-shrink: 0; padding: 0.375rem 0.75rem; font-size: 0.75rem; font-weight: 800; border-radius: 999px; }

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