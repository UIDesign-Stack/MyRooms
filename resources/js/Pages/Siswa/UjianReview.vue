<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({ ujian: Object, soal: Array });

const jenis = {
    benar: { label: 'Benar', warna: '#059669' },
    sebagian: { label: 'Sebagian', warna: '#d97706' },
    salah: { label: 'Salah', warna: '#e11d48' },
    menunggu: { label: 'Menunggu koreksi', warna: '#64748b' },
};
const hasil = (s) => s.skor === null ? 'menunggu' : s.skor >= s.bobot ? 'benar' : s.skor > 0 ? 'sebagian' : 'salah';

const semua = computed(() => props.soal.map((s, i) => ({ ...s, nomor: i + 1, hasil: hasil(s) })));
const jumlah = (k) => semua.value.filter(s => s.hasil === k).length;
const saring = ref('');
const tampil = computed(() => semua.value.filter(s => !saring.value || s.hasil === saring.value));

// Satu soal per layar. Nomor yang tampil mengikuti saringan.
const aktif = ref(1);
const posisi = computed(() => Math.max(0, tampil.value.findIndex(x => x.nomor === aktif.value)));
const satu = computed(() => tampil.value[posisi.value]);
const geser = (n) => (aktif.value = tampil.value[posisi.value + n].nomor);

const pesan = computed(() => {
    const n = props.ujian.nilai;
    if (n === null) return 'Nilai akhir menunggu koreksi guru.';
    return n >= 85 ? 'Hebat sekali, pertahankan!' : n >= 70 ? 'Bagus, sedikit lagi makin mantap.' : 'Yuk pelajari lagi soal yang masih salah.';
});
</script>

<template>
    <Head :title="`Review ${ujian.judul}`" />

    <GuruLayout>
        <template #title>Review Ujian</template>

        <div class="mx-auto max-w-3xl space-y-4 pb-2">
            <Link :href="route('siswa.ujian.index')" class="inline-block rounded-full bg-white px-4 py-2 text-sm font-semibold text-indigo-700 shadow">Kembali ke daftar ujian</Link>

            <section class="sampul">
                <div class="cincin" :style="{ '--p': (ujian.nilai ?? 0) + '%' }">
                    <span>{{ ujian.nilai ?? '?' }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="break-words text-xl font-extrabold">{{ ujian.judul }}</h2>
                    <p class="text-sm text-indigo-200">{{ ujian.mapel }}</p>
                    <p class="mt-2 text-sm font-semibold">{{ pesan }}</p>
                </div>
            </section>

            <section class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <button v-for="(j, k) in jenis" :key="k" type="button" class="saring" :style="{ '--w': j.warna }" :class="{ aktif: saring === k }" :aria-pressed="saring === k" @click="saring = saring === k ? '' : k">
                    <span class="block text-2xl font-extrabold">{{ jumlah(k) }}</span>
                    <span class="block text-xs font-semibold">{{ j.label }}</span>
                </button>
            </section>
            <nav v-if="satu" class="peta" aria-label="Nomor soal">
                <button v-for="x in tampil" :key="x.nomor" type="button" class="no" :class="{ pilih: x.nomor === satu.nomor }" :style="{ background: jenis[x.hasil].warna }" :aria-label="`Soal ${x.nomor}, ${jenis[x.hasil].label}`" :aria-current="x.nomor === satu.nomor" @click="aktif = x.nomor">
                    {{ x.nomor }}
                </button>
            </nav>

            <article v-for="s in (satu ? [satu] : [])" :key="s.nomor" class="soal" :style="{ '--w': jenis[s.hasil].warna }">
                <header class="kepala">
                    <span class="nomor">{{ s.nomor }}</span>
                    <strong class="flex-1">{{ jenis[s.hasil].label }}</strong>
                    <span v-if="s.skor !== null" class="text-sm font-bold">{{ s.skor }} / {{ s.bobot }} poin</span>
                </header>

                <div class="p-5">
                    <p class="whitespace-pre-line break-words text-lg text-slate-800">{{ s.pertanyaan }}</p>

                    <ul v-if="s.tipe === 'pg'" class="mt-4 space-y-2">
                        <li v-for="(o, n) in s.opsi" :key="n" class="opsi" :class="{ kunci: o.benar, keliru: o.dipilih && !o.benar }">
                            <span class="huruf">{{ String.fromCharCode(65 + n) }}</span>
                            <span class="min-w-0 flex-1 break-words">{{ o.teks }}</span>
                            <span class="flex flex-col items-end text-xs font-bold">
                                <span v-if="o.dipilih">Jawabanmu</span>
                                <span v-if="o.benar" class="text-emerald-700">Kunci</span>
                            </span>
                        </li>
                    </ul>

                    <div v-else class="mt-4 space-y-3 text-sm">
                        <div class="kotak bg-blue-50 text-blue-900">
                            <strong class="block">Jawabanmu</strong>
                            <p class="whitespace-pre-line break-words">{{ s.jawaban_teks || 'Tidak dijawab' }}</p>
                        </div>
                        <div v-if="s.contoh" class="kotak bg-emerald-50 text-emerald-900">
                            <strong class="block">Contoh jawaban</strong>
                            <p class="whitespace-pre-line break-words">{{ s.contoh }}</p>
                        </div>
                        <div v-if="s.catatan" class="kotak bg-amber-50 text-amber-900">
                            <strong class="block">Catatan guru</strong>
                            <p class="break-words">{{ s.catatan }}</p>
                        </div>
                    </div>
                </div>
            </article>

            <div v-if="satu" class="bawah">
                <button type="button" class="tombol" :disabled="posisi === 0" @click="geser(-1)">Sebelumnya</button>
                <span class="text-sm font-bold text-slate-600">{{ posisi + 1 }} / {{ tampil.length }}</span>
                <button type="button" class="tombol utama" :disabled="posisi === tampil.length - 1" @click="geser(1)">Berikutnya</button>
            </div>

            <p v-if="!tampil.length" class="rounded-2xl bg-white py-10 text-center text-sm text-slate-500">Tidak ada soal dengan status ini.</p>
        </div>
    </GuruLayout>
</template>

<style scoped>
.peta { display: grid; grid-template-columns: repeat(auto-fill, minmax(2.5rem, 1fr)); gap: 0.5rem; max-height: 9.5rem; overflow-y: auto; padding: 0.75rem; background: #fff; border-radius: 1rem; box-shadow: 0 4px 12px rgb(30 27 75 / 0.08); }
.no { height: 2.5rem; font-size: 0.875rem; font-weight: 800; color: #fff; border-radius: 0.625rem; }
.no.pilih { outline: 3px solid #1e1b4b; outline-offset: -3px; box-shadow: inset 0 0 0 5px #fff; }
.bawah { position: sticky; bottom: 0; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem; background: #fff; border-radius: 1rem; box-shadow: 0 -4px 18px rgb(30 27 75 / 0.15); }
.tombol { padding: 0.625rem 1.1rem; font-size: 0.875rem; font-weight: 700; color: #334155; border: 2px solid #cbd5e1; border-radius: 0.75rem; }
.tombol.utama { color: #fff; background: #4f46e5; border-color: #4f46e5; }
.tombol:disabled { opacity: 0.35; }

/* Sampul dibuat lebih ringkas di HP agar soal cepat terlihat */
@media (max-width: 640px) {
    .sampul { padding: 1rem !important; }
    .cincin { width: 5rem !important; height: 5rem !important; }
    .cincin span { width: 4rem !important; height: 4rem !important; font-size: 1.25rem !important; }
}
.sampul { display: flex; align-items: center; gap: 1.25rem; padding: 1.5rem; color: #fff; background: linear-gradient(120deg, #4338ca, #7c3aed); border-radius: 1.25rem; }
.cincin { display: grid; flex-shrink: 0; place-items: center; width: 7rem; height: 7rem; border-radius: 50%; background: conic-gradient(#34d399 var(--p), rgb(255 255 255 / 0.25) 0); }
.cincin span { display: grid; place-items: center; width: 5.5rem; height: 5.5rem; font-size: 1.75rem; font-weight: 800; color: #312e81; background: #fff; border-radius: 50%; }
.saring { padding: 0.75rem; color: var(--w); background: #fff; border: 2px solid transparent; border-radius: 1rem; box-shadow: 0 4px 12px rgb(30 27 75 / 0.08); }
.saring.aktif { border-color: var(--w); }
.soal { overflow: hidden; background: #fff; border-radius: 1rem; box-shadow: 0 6px 18px rgb(30 27 75 / 0.1); }
.kepala { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1.25rem; color: #fff; background: var(--w); }
.nomor { display: grid; place-items: center; width: 2rem; height: 2rem; font-weight: 800; color: var(--w); background: #fff; border-radius: 50%; }
.opsi { display: flex; align-items: center; gap: 0.75rem; padding: 0.625rem 1rem; border: 2px solid #e2e8f0; border-radius: 0.875rem; }
.opsi.kunci { background: #ecfdf5; border-color: #059669; }
.opsi.keliru { background: #fff1f2; border-color: #e11d48; }
.huruf { display: grid; flex-shrink: 0; place-items: center; width: 2rem; height: 2rem; font-weight: 700; background: #f1f5f9; border-radius: 50%; }
.kunci .huruf { color: #fff; background: #059669; }
.keliru .huruf { color: #fff; background: #e11d48; }
.kotak { padding: 0.75rem 1rem; border-radius: 0.875rem; }
</style>