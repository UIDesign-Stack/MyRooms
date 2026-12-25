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

const jumlah = (k) => props.ujian.filter(u => kelompok(u) === k).length;
const mulai = () => router.post(route('siswa.ujian.mulai', pilih.value.id), {}, { onFinish: () => (pilih.value = null) });
</script>

<template>
    <Head title="Ujian" />

    <GuruLayout>
        <template #title>Ujian</template>

        <div class="mx-auto max-w-4xl">
            <section class="sampul">
                <svg class="hias" viewBox="0 0 160 160" aria-hidden="true">
                    <circle cx="80" cy="80" r="74" fill="#fff" opacity="0.12" />
                    <circle cx="80" cy="88" r="48" fill="#fff" />
                    <rect x="70" y="22" width="20" height="14" rx="4" fill="#fbbf24" />
                    <path d="M80 88V58M80 88l20 12" stroke="#4f46e5" stroke-width="7" stroke-linecap="round" />
                    <circle cx="80" cy="88" r="6" fill="#f43f5e" />
                </svg>
                <p class="text-2xl font-extrabold">{{ jumlah('aktif') ? `${jumlah('aktif')} ujian sedang dibuka` : 'Belum ada ujian yang dibuka' }}</p>
                <p class="mt-1 text-sm text-indigo-100">{{ jumlah('aktif') ? 'Siapkan dirimu, lalu kerjakan dengan tenang.' : 'Gunakan waktu ini untuk belajar.' }}</p>

                <div class="mt-5 grid grid-cols-3 gap-3">
                    <button v-for="[k, label] in daftarTab" :key="k" type="button" class="tab" :class="{ aktif: tab === k }" :aria-pressed="tab === k" @click="tab = k">
                        <span class="block text-3xl font-extrabold">{{ jumlah(k) }}</span>
                        <span class="block text-xs font-semibold">{{ label }}</span>
                    </button>
                </div>
            </section>

            <ul v-if="hasil.length" class="mt-5 space-y-3">
                <li v-for="u in hasil" :key="u.id" class="baris">
                    <span class="ikon">{{ u.mapel.charAt(0) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold text-slate-800">{{ u.judul }}</p>
                        <p class="text-xs font-semibold text-indigo-600">{{ u.mapel }}</p>
                        <p class="text-xs text-slate-400">{{ u.mulai }}, {{ u.durasi }} menit</p>
                    </div>
                    <button v-if="u.status === 'buka'" type="button" class="aksi bg-indigo-600 text-white" @click="pilih = u">Mulai</button>
                    <Link v-else-if="u.status === 'lanjut'" :href="route('siswa.ujian.kerjakan', u.id)" class="aksi bg-amber-500 text-white">Lanjutkan</Link>
                    <div v-else-if="u.status === 'selesai'" class="flex flex-col items-end gap-2">
                        <span class="text-sm font-extrabold text-emerald-600">{{ u.nilai ?? 'Sudah dikumpulkan' }}</span>
                        <Link v-if="u.bisa_review" :href="route('siswa.ujian.review', u.id)" class="aksi border border-indigo-600 text-indigo-700">Lihat hasil</Link>
                    </div>
                    <span v-else-if="u.status === 'terlewat'" class="aksi bg-rose-50 text-rose-600">Terlewat</span>
                    <span v-else class="aksi bg-slate-100 text-slate-500">Belum dibuka</span>
                </li>
            </ul>

            <div v-else class="kosong">
                <svg viewBox="0 0 220 160" class="mx-auto h-40" aria-hidden="true">
                    <ellipse cx="110" cy="146" rx="80" ry="9" fill="#e0e7ff" />
                    <rect x="66" y="20" width="88" height="120" rx="10" fill="#fff" stroke="#a5b4fc" stroke-width="3" />
                    <rect x="90" y="12" width="40" height="18" rx="6" fill="#4f46e5" />
                    <path d="M82 52h56M82 68h40" stroke="#c7d2fe" stroke-width="6" stroke-linecap="round" />
                    <circle cx="96" cy="96" r="4" fill="#312e81" />
                    <circle cx="124" cy="96" r="4" fill="#312e81" />
                    <path d="M98 112q12 10 24 0" fill="none" stroke="#312e81" stroke-width="4" stroke-linecap="round" />
                    <path d="M166 120l26-52 10 5-26 52-12 8z" fill="#f59e0b" />
                    <path d="M40 46l4 9 9 4-9 4-4 9-4-9-9-4 9-4z" fill="#fbbf24" />
                </svg>
                <p class="mt-3 text-lg font-extrabold text-slate-800">Tidak ada ujian di sini</p>
                <p class="mt-1 text-sm text-slate-500">{{ tab === 'aktif' ? 'Ujian yang dibuka guru akan muncul di sini.' : tab === 'terjadwal' ? 'Belum ada jadwal ujian baru.' : 'Ujian yang sudah lewat akan muncul di sini.' }}</p>
            </div>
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

<style scoped>
.sampul { position: relative; overflow: hidden; padding: 1.5rem; color: #fff; background: linear-gradient(120deg, #4338ca, #7c3aed); border-radius: 1.25rem; }
.hias { position: absolute; top: -0.5rem; right: 1rem; width: 8rem; height: 8rem; }
@media (max-width: 640px) { .hias { display: none; } }
.tab { padding: 0.75rem; text-align: left; background: rgb(255 255 255 / 0.15); border-radius: 0.875rem; }
.tab.aktif { color: #3730a3; background: #fff; box-shadow: 0 8px 18px rgb(0 0 0 / 0.2); }
.baris { display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #fff; border-left: 6px solid #4f46e5; border-radius: 0.875rem; box-shadow: 0 4px 14px rgb(30 27 75 / 0.08); }
.ikon { display: grid; flex-shrink: 0; place-items: center; width: 3rem; height: 3rem; font-size: 1.25rem; font-weight: 800; color: #fff; background: #4f46e5; border-radius: 0.875rem; }
.aksi { flex-shrink: 0; padding: 0.5rem 1rem; font-size: 0.75rem; font-weight: 800; border-radius: 999px; }
.kosong { margin-top: 1.25rem; padding: 2rem 1rem; text-align: center; background: #fff; border-radius: 1.25rem; box-shadow: 0 8px 24px rgb(30 27 75 / 0.08); }
</style>