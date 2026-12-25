<script setup>
import { ref, computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    mapel: { type: Array, default: () => [] },
    kkm: { type: Number, default: null },
});

const urut = computed(() => [...props.mapel].sort((a, b) => tuntas(a.rata) - tuntas(b.rata) || a.nama.localeCompare(b.nama)));
const dibuka = ref(null);
const panelHp = ref(false);
const rinci = computed(() => urut.value.find(m => m.nama === dibuka.value) ?? urut.value[0]);

const tuntas = (n) => props.kkm === null || Math.round(n) >= props.kkm;
const warna = (n) => !tuntas(n) ? '#e11d48' : n >= 85 ? '#059669' : '#4f46e5';

const rata = computed(() => props.mapel.length
    ? Math.round(props.mapel.reduce((a, m) => a + m.rata, 0) / props.mapel.length * 10) / 10
    : 0);
const terbaik = computed(() => [...props.mapel].sort((a, b) => b.rata - a.rata)[0]);
const perluBelajar = computed(() => props.kkm === null ? [] : props.mapel.filter(m => !tuntas(m.rata)));
</script>

<template>
    <Head title="Nilai Saya" />

    <GuruLayout>
        <template #title>Nilai Saya</template>

        <div v-if="mapel.length" class="mx-auto max-w-5xl space-y-5">
            <section class="sampul">
                <div>
                    <p class="text-sm text-indigo-200">Rata-rata semester ini</p>
                    <p class="text-5xl font-extrabold">{{ rata }}</p>
                    <p v-if="kkm !== null" class="text-xs text-indigo-200">KKM {{ kkm }}</p>
                </div>
                <div class="text-sm">
                    <p>Nilai tertinggi: <strong>{{ terbaik.nama }} ({{ terbaik.rata }})</strong></p>
                    <p v-if="kkm !== null" class="mt-1">
                        {{ perluBelajar.length ? `Di bawah KKM: ${perluBelajar.map(m => m.nama).join(', ')}` : 'Semua mata pelajaran mencapai KKM' }}
                    </p>
                </div>
            </section>

            <div class="grid items-start gap-5 lg:grid-cols-[20rem_1fr]">
                <ul class="daftar">
                    <li v-for="m in urut" :key="m.nama">
                        <button type="button" class="baris" :class="{ aktif: rinci.nama === m.nama }" :aria-pressed="rinci.nama === m.nama" @click="dibuka = m.nama; panelHp = true">
                            <span class="ikon" :style="{ background: warna(m.rata) }">{{ m.nama.charAt(0) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold text-slate-800">{{ m.nama }}</span>
                                <span class="batang"><span :style="{ width: m.rata + '%', background: warna(m.rata) }"></span></span>
                            </span>
                            <strong class="text-lg" :style="{ color: warna(m.rata) }">{{ m.rata }}</strong>
                        </button>

                    </li>
                </ul>

                <section class="rinci hidden lg:block">
                    <div class="flex items-center justify-between gap-6">
                        <div class="min-w-0">
                            <h2 class="break-words text-2xl font-extrabold text-slate-800">{{ rinci.nama }}</h2>
                            <p class="mt-1 text-sm font-bold" :style="{ color: warna(rinci.rata) }">
                                {{ kkm === null ? `${rinci.daftar.length} nilai` : tuntas(rinci.rata) ? 'Sudah mencapai KKM' : 'Belum mencapai KKM' }}
                            </p>
                        </div>
                        <span class="cincin" :style="{ '--p': rinci.rata + '%', '--w': warna(rinci.rata) }">
                            <span :style="{ color: warna(rinci.rata) }">{{ rinci.rata }}</span>
                        </span>
                    </div>

                    <ul class="mt-6 space-y-3">
                        <li v-for="(n, i) in rinci.daftar" :key="i" class="flex items-center justify-between gap-4 rounded-xl border border-slate-100 p-4">
                            <span class="min-w-0 break-words text-sm text-slate-700"><span class="lencana">{{ n.jenis }}</span>{{ n.judul }}</span>
                            <strong class="text-xl" :style="{ color: warna(n.nilai) }">{{ n.nilai }}</strong>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Di HP rincian muncul dari bawah layar -->
            <div v-if="panelHp" class="fixed inset-0 z-[60] flex items-end bg-slate-950/50 lg:hidden" @click.self="panelHp = false">
                <div class="lembar-bawah" role="dialog" aria-modal="true" :aria-label="`Rincian ${rinci.nama}`">
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 p-4">
                        <div class="min-w-0">
                            <h2 class="truncate font-bold text-slate-800">{{ rinci.nama }}</h2>
                            <p class="text-sm font-bold" :style="{ color: warna(rinci.rata) }">Rata-rata {{ rinci.rata }}</p>
                        </div>
                        <button type="button" class="rounded-full bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600" @click="panelHp = false">Tutup</button>
                    </div>

                    <ul class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto overscroll-contain px-4 pb-6">
                        <li v-for="(n, i) in rinci.daftar" :key="i" class="flex items-center justify-between gap-4 py-3">
                            <span class="min-w-0 break-words text-sm text-slate-700"><span class="lencana">{{ n.jenis }}</span>{{ n.judul }}</span>
                            <strong class="text-lg" :style="{ color: warna(n.nilai) }">{{ n.nilai }}</strong>
                        </li>
                    </ul>
                </div>
            </div>

            <p class="text-xs text-slate-400">Rata-rata dihitung sederhana dari nilai yang sudah keluar, bukan nilai rapor.</p>
        </div>

        <p v-else class="rounded-xl border border-dashed border-slate-300 py-12 text-center text-sm text-slate-500">Belum ada nilai.</p>
    </GuruLayout>
</template>

<style scoped>
.sampul { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.5rem; color: #fff; background: linear-gradient(120deg, #4338ca, #7c3aed); border-radius: 1rem; }
.daftar { overflow: hidden; background: #fff; border-radius: 1rem; box-shadow: 0 8px 24px rgb(30 27 75 / 0.1); }
.baris { display: flex; align-items: center; gap: 0.75rem; width: 100%; padding: 0.75rem 1rem; text-align: left; border-left: 5px solid transparent; border-bottom: 1px solid #f1f5f9; }
.baris:hover { background: #f8fafc; }
.baris.aktif { background: #eef2ff; border-left-color: #4f46e5; }
.ikon { display: grid; flex-shrink: 0; place-items: center; width: 2.5rem; height: 2.5rem; font-weight: 800; color: #fff; border-radius: 0.75rem; }
.batang { display: block; height: 6px; margin-top: 0.375rem; overflow: hidden; background: #e2e8f0; border-radius: 999px; }
.batang span { display: block; height: 100%; }
@media (min-width: 1024px) { .daftar { max-height: 70vh; overflow-y: auto; } }
.lembar-bawah { display: flex; flex-direction: column; width: 100%; max-height: 80vh; background: #fff; border-radius: 1.25rem 1.25rem 0 0; }
.rinci { padding: 1.75rem; background: #fff; border-radius: 1rem; box-shadow: 0 8px 24px rgb(30 27 75 / 0.1); }
.cincin { display: grid; place-items: center; width: 6rem; height: 6rem; margin: 0 auto; border-radius: 50%; background: conic-gradient(var(--w) var(--p), #e2e8f0 0); }
.cincin > span { display: grid; place-items: center; width: 4.75rem; height: 4.75rem; font-size: 1.35rem; font-weight: 800; background: #fff; border-radius: 50%; }
.lencana { margin-right: 0.5rem; padding: 0.125rem 0.5rem; font-size: 0.7rem; font-weight: 700; color: #4338ca; background: #eef2ff; border-radius: 999px; }
</style>