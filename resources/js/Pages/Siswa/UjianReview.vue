<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

defineProps({ ujian: Object, soal: Array });

const hasil = (s) => {
    if (s.skor === null) return { label: 'Menunggu koreksi guru', warna: 'text-slate-500' };
    if (s.skor >= s.bobot) return { label: 'Benar', warna: 'text-emerald-600' };
    if (s.skor > 0) return { label: 'Sebagian benar', warna: 'text-amber-600' };
    return { label: 'Salah', warna: 'text-rose-600' };
};
</script>

<template>
    <Head :title="`Review ${ujian.judul}`" />

    <GuruLayout>
        <template #title>Review Ujian</template>

        <div class="mx-auto max-w-3xl space-y-4">
            <Link :href="route('siswa.ujian.index')" class="text-sm font-semibold text-indigo-700">Kembali ke daftar ujian</Link>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold text-slate-800">{{ ujian.judul }}</h2>
                <p class="text-xs text-slate-500">{{ ujian.mapel }}</p>
                <p class="mt-2 text-3xl font-extrabold text-indigo-700">{{ ujian.nilai ?? 'Menunggu koreksi' }}</p>
            </div>

            <article v-for="(s, i) in soal" :key="i" class="rounded bg-[#fffcf0] p-6 shadow">
                <div class="flex justify-between gap-4 text-sm font-semibold">
                    <span class="text-slate-500">Soal {{ i + 1 }}</span>
                    <span :class="hasil(s).warna">{{ hasil(s).label }}<template v-if="s.skor !== null">, {{ s.skor }} dari {{ s.bobot }} poin</template></span>
                </div>
                <p class="mt-3 whitespace-pre-line break-words text-slate-800">{{ s.pertanyaan }}</p>

                <ul v-if="s.tipe === 'pg'" class="mt-4 space-y-2">
                    <li v-for="(o, n) in s.opsi" :key="n" class="rounded-lg border p-3 text-sm" :class="o.benar ? 'border-emerald-500 bg-emerald-50' : o.dipilih ? 'border-rose-500 bg-rose-50' : 'border-slate-200'">
                        {{ String.fromCharCode(65 + n) }}. {{ o.teks }}
                        <strong v-if="o.dipilih" class="ml-2">Jawabanmu</strong>
                        <strong v-if="o.benar" class="ml-2 text-emerald-700">Kunci jawaban</strong>
                    </li>
                </ul>

                <div v-else class="mt-4 space-y-3 text-sm">
                    <p class="whitespace-pre-line break-words text-blue-900"><strong>Jawabanmu: </strong>{{ s.jawaban_teks || 'Tidak dijawab' }}</p>
                    <p v-if="s.contoh" class="whitespace-pre-line text-emerald-800"><strong>Contoh jawaban: </strong>{{ s.contoh }}</p>
                    <p v-if="s.catatan" class="text-rose-700"><strong>Catatan guru: </strong>{{ s.catatan }}</p>
                </div>
            </article>
        </div>
    </GuruLayout>
</template>
