<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({ ujian: { type: Array, default: () => [] } });

const tab = ref('aktif');
const daftarTab = [['aktif', 'Sedang dibuka'], ['terjadwal', 'Terjadwal'], ['selesai', 'Riwayat']];
const kelompok = (u) => ['buka', 'lanjut'].includes(u.status) ? 'aktif' : u.status === 'terjadwal' ? 'terjadwal' : 'selesai';
const hasil = computed(() => props.ujian.filter(u => kelompok(u) === tab.value));
const pilih = ref(null); // ujian yang menunggu konfirmasi mulai

const mulai = () => router.post(route('siswa.ujian.mulai', pilih.value.id), {}, { onFinish: () => (pilih.value = null) });
</script>

<template>
    <Head title="Ujian" />

    <GuruLayout>
        <template #title>Ujian</template>

        <div class="mx-auto max-w-4xl">
            <div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200">
                <button v-for="[k, label] in daftarTab" :key="k" type="button" class="whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold" :class="tab === k ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500'" @click="tab = k">
                    {{ label }} ({{ ujian.filter(u => kelompok(u) === k).length }})
                </button>
            </div>

            <ul v-if="hasil.length" class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                <li v-for="u in hasil" :key="u.id" class="flex items-center gap-4 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ u.judul }}</p>
                        <p class="text-xs text-slate-500">{{ u.mapel }}, {{ u.mulai }}, {{ u.durasi }} menit</p>
                    </div>
                    <button v-if="u.status === 'buka'" type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white" @click="pilih = u">Mulai</button>
                    <Link v-else-if="u.status === 'lanjut'" :href="route('siswa.ujian.kerjakan', u.id)" class="rounded-lg bg-amber-500 px-4 py-2 text-xs font-semibold text-white">Lanjutkan</Link>
                    <span v-else-if="u.status === 'selesai'" class="flex items-center gap-3 text-sm font-bold text-emerald-600">
                        {{ u.nilai ?? 'Sudah dikumpulkan' }}
                        <Link v-if="u.bisa_review" :href="route('siswa.ujian.review', u.id)" class="rounded-lg border border-indigo-600 px-3 py-1.5 text-xs text-indigo-700">Lihat hasil</Link>
                    </span>
                    <span v-else-if="u.status === 'terlewat'" class="text-xs font-bold text-rose-600">Terlewat</span>
                </li>
            </ul>
            <p v-else class="rounded-xl border border-dashed border-slate-300 py-12 text-center text-sm text-slate-500">Tidak ada ujian di sini.</p>
        </div>

        <div v-if="pilih" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6">
                <h2 class="font-bold text-slate-800">Mulai {{ pilih.judul }}?</h2>
                <p class="mt-2 text-sm text-slate-600">Waktu terus berjalan sampai ujian ditutup. Jangan pindah tab: lebih dari {{ pilih.batas_pindah }} kali, ujian otomatis dikumpulkan.</p>
                <div class="mt-5 flex justify-end gap-3 text-sm font-semibold">
                    <button type="button" class="text-slate-500" @click="pilih = null">Batal</button>
                    <button type="button" class="rounded-lg bg-indigo-600 px-4 py-2 text-white" @click="mulai">Mulai ujian</button>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
