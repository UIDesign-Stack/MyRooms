<script setup>
import { ref, computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import WajahStatus from '@/Components/WajahStatus.vue';

const props = defineProps({ absensi: { type: Array, default: () => [] } });

// Urutan dari yang paling perlu diperhatikan
const status = { alpa: ['Alpa', '#e11d48'], sakit: ['Sakit', '#0284c7'], izin: ['Izin', '#d97706'], hadir: ['Hadir', '#059669'] };

const mapel = ref('');
const daftarMapel = computed(() => [...new Set(props.absensi.map(a => a.mapel))].sort());
const data = computed(() => props.absensi.filter(a => !mapel.value || a.mapel === mapel.value));
const jumlah = (k) => data.value.filter(a => a.status === k).length;
const persen = computed(() => data.value.length ? Math.round(jumlah('hadir') / data.value.length * 100) : 0);

// Bulan awal mengikuti data terbaru
const awal = props.absensi[0] ? new Date(`${props.absensi[0].tanggal}T00:00:00`) : new Date();
const bulan = ref(new Date(awal.getFullYear(), awal.getMonth(), 1));
const geser = (n) => {
    bulan.value = new Date(bulan.value.getFullYear(), bulan.value.getMonth() + n, 1);
    dipilih.value = null;
};
const judulBulan = computed(() => bulan.value.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }));

const dipilih = ref(props.absensi[0]?.tanggal ?? null);
const pesan = { hadir: 'Hebat, kamu hadir!', izin: 'Kamu izin hari ini.', sakit: 'Semoga lekas sembuh.', alpa: 'Tidak ada keterangan. Jangan sampai terulang, ya.' };
const hari = computed(() => {
    const th = bulan.value.getFullYear();
    const bl = bulan.value.getMonth();
    const kosong = (bulan.value.getDay() + 6) % 7; // minggu dimulai Senin
    const total = new Date(th, bl + 1, 0).getDate();

    return [
        ...Array(kosong).fill(null),
        ...Array.from({ length: total }, (_, i) => {
            const tgl = `${th}-${String(bl + 1).padStart(2, '0')}-${String(i + 1).padStart(2, '0')}`;
            const catatan = data.value.filter(a => a.tanggal === tgl);
            const utama = Object.keys(status).find(k => catatan.some(a => a.status === k));
            return { nomor: i + 1, tgl, catatan, utama };
        }),
    ];
});
const rincian = computed(() => hari.value.find(h => h && h.tgl === dipilih.value));
</script>

<template>
    <Head title="Absensi Saya" />

    <GuruLayout>
        <template #title>Absensi Saya</template>

        <div class="mx-auto grid max-w-5xl items-start gap-5 lg:grid-cols-[18rem_1fr]">
            <aside class="kartu ringkas">
                <div class="cincin" :style="{ '--p': persen + '%' }">
                    <div>
                        <span class="block text-4xl font-extrabold">{{ persen }}%</span>
                        <span class="block text-xs">kehadiran</span>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <div v-for="([label, warna], k) in status" :key="k" class="rounded-xl bg-white p-3 text-center">
                        <span class="block text-2xl font-bold" :style="{ color: warna }">{{ jumlah(k) }}</span>
                        <span class="block text-xs text-slate-500">{{ label }}</span>
                    </div>
                </div>

                <select v-model="mapel" aria-label="Mata pelajaran" class="mt-4 w-full rounded-lg border-0 text-sm text-slate-700">
                    <option value="">Semua mapel</option>
                    <option v-for="m in daftarMapel" :key="m" :value="m">{{ m }}</option>
                </select>
            </aside>

            <section class="kartu p-4 sm:p-6">
                <div class="flex items-center justify-between">
                    <button type="button" class="geser" @click="geser(-1)">Sebelumnya</button>
                    <h2 class="text-lg font-bold capitalize text-slate-800">{{ judulBulan }}</h2>
                    <button type="button" class="geser" @click="geser(1)">Berikutnya</button>
                </div>

                <div class="kalender mt-4">
                    <span v-for="h in ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']" :key="h" class="text-center text-xs font-bold text-slate-400">{{ h }}</span>
                    <template v-for="(h, i) in hari" :key="i">
                        <span v-if="!h"></span>
                        <button v-else type="button" class="hari" :class="{ ada: h.utama, pilih: dipilih === h.tgl }" :style="h.utama ? { background: status[h.utama][1] } : {}" :disabled="!h.utama" :aria-label="h.utama ? `Tanggal ${h.nomor}, ${status[h.utama][0]}` : `Tanggal ${h.nomor}`" @click="dipilih = h.tgl">
                            <span class="font-bold">{{ h.nomor }}</span>
                            <span v-if="h.utama" class="hidden text-xs sm:block">{{ status[h.utama][0] }}</span>
                        </button>
                    </template>
                </div>

                <div v-if="rincian?.utama" :key="rincian.tgl + rincian.utama" class="mt-5 flex items-center gap-4 rounded-2xl bg-slate-50 p-4">
                    <WajahStatus :status="rincian.utama" class="h-28 w-28 shrink-0" />
                    <div>
                        <p class="text-lg font-extrabold" :style="{ color: status[rincian.utama][1] }">{{ status[rincian.utama][0] }}</p>
                        <p class="text-sm text-slate-600">{{ pesan[rincian.utama] }}</p>
                    </div>
                </div>

                <ul v-if="rincian" class="mt-3 divide-y divide-slate-100">
                    <li v-for="a in rincian.catatan" :key="a.id" class="flex justify-between gap-4 py-3 text-sm">
                        <span class="min-w-0">
                            <span class="block text-slate-800">{{ a.mapel }}</span>
                            <span v-if="a.alasan" class="block break-words text-xs text-slate-500">{{ a.alasan }}</span>
                        </span>
                        <span class="font-bold" :style="{ color: status[a.status]?.[1] }">{{ status[a.status]?.[0] ?? a.status }}</span>
                    </li>
                </ul>
                <p v-else class="mt-5 text-center text-xs text-slate-400">Klik tanggal berwarna untuk melihat rinciannya.</p>
            </section>
        </div>
    </GuruLayout>
</template>

<style scoped>
.kartu { background: #fff; border-radius: 1rem; box-shadow: 0 8px 24px rgb(30 27 75 / 0.1); }
.ringkas { padding: 1.25rem; color: #fff; background: linear-gradient(160deg, #4338ca, #7c3aed); }

.cincin { display: grid; place-items: center; width: 11rem; height: 11rem; margin: 0 auto; border-radius: 50%; background: conic-gradient(#34d399 var(--p), rgb(255 255 255 / 0.2) 0); }
.cincin > div { display: grid; align-content: center; width: 8.5rem; height: 8.5rem; text-align: center; background: #4c35c4; border-radius: 50%; }

.kalender { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 0.4rem; }
.hari { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 3.75rem; color: #94a3b8; background: #f1f5f9; border-radius: 0.75rem; }
.hari.ada { color: #fff; }
.hari.ada:hover { filter: brightness(1.1); }
.hari.pilih { outline: 3px solid #1e1b4b; outline-offset: 2px; }

.geser { padding: 0.375rem 0.75rem; font-size: 0.75rem; font-weight: 700; color: #4338ca; background: #eef2ff; border-radius: 999px; }
</style>