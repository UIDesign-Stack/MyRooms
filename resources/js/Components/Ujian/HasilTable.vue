<script setup>
const props = defineProps({
    siswa: { type: Array, required: true },
    ujian: { type: Object, required: true },
    susulan: { type: Object, required: true },
    submitted: Boolean,
    bisaSusulan: { type: Function, required: true },
    belumTuntas: { type: Function, required: true },
    tuntas: { type: Function, required: true },
    salah: { type: Function, required: true },
});
defineEmits(['log']);

const STATUS = {
    selesai: { label: 'Selesai', tone: 'tone-emerald' },
    susulan: { label: 'Nilai susulan', tone: 'bg-sky-50 text-sky-700' },
    mengerjakan: { label: 'Mengerjakan', tone: 'bg-sky-50 text-sky-700' },
    belum: { label: 'Belum mulai', tone: 'bg-slate-100 text-slate-500' },
};

const statusTeks = (s) => (s.status === 'belum' && props.ujian.dapat_susulan ? 'Tidak ikut' : STATUS[s.status].label);
const bulat = (n) => (n === null || n === undefined ? '-' : Math.round(n));
const warnaNilai = (n) => (n >= 80 ? 'text-emerald-600' : n >= 70 ? 'text-amber-600' : 'text-rose-600');
const initials = (nama) => nama.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Status</th>
                    <th class="text-center">Durasi</th>
                    <th class="text-center">Nilai PG</th>
                    <th v-if="ujian.ada_essay" class="text-center">Nilai Essay</th>
                    <th class="text-center">Nilai Akhir</th>
                    <th class="text-center">Pindah Tab</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="s in siswa" :key="s.id">
                    <td>
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">{{ initials(s.nama) }}</div>
                            <div class="min-w-0">
                                <div class="font-medium text-slate-800">{{ s.nama }}</div>
                                <div class="text-xs text-slate-400"><span class="font-mono">{{ s.nis }}</span> · {{ s.kelas }}</div>
                            </div>
                        </div>
                    </td>
                    <td data-label="Status"><span class="tag" :class="STATUS[s.status].tone">{{ statusTeks(s) }}</span></td>
                    <td data-label="Durasi" class="text-xs text-slate-500 md:text-center">{{ s.durasi !== null && s.status !== 'susulan' ? s.durasi + ' mnt' : '-' }}</td>
                    <td data-label="Nilai PG" class="font-semibold text-slate-700 md:text-center">{{ s.status === 'susulan' ? '-' : bulat(s.pg) }}</td>
                    <td v-if="ujian.ada_essay" data-label="Nilai Essay" class="md:text-center">
                        <span v-if="s.essay !== null" class="font-semibold text-slate-700">{{ bulat(s.essay) }}</span>
                        <span v-else-if="s.menunggu" class="tag tone-amber">Menunggu</span>
                        <span v-else class="text-slate-300">-</span>
                    </td>
                    <td data-label="Nilai Akhir" class="md:text-center">
                        <div class="text-right md:text-center">
                            <!-- Nilai susulan: siswa tidak ikut atau sudah punya nilai susulan -->
                            <input
                                v-if="bisaSusulan(s)"
                                v-model="susulan[s.id]"
                                type="number"
                                inputmode="decimal"
                                min="0"
                                max="100"
                                step="0.5"
                                placeholder="0-100"
                                :aria-label="`Nilai susulan ${s.nama}`"
                                class="form-input !w-20 !px-2 !py-1.5 text-center"
                                :class="{ 'form-input-error': submitted && salah(s) }"
                            />
                            <span v-else-if="s.akhir !== null" class="text-lg font-extrabold" :class="warnaNilai(s.akhir)">{{ bulat(s.akhir) }}</span>
                            <span v-else class="text-slate-300">-</span>

                            <span v-if="belumTuntas(s)" class="block text-[10px] font-semibold text-rose-600">Belum tuntas · KKM {{ s.kkm }}</span>
                            <span v-else-if="tuntas(s)" class="block text-[10px] font-semibold text-emerald-600">Tuntas</span>
                            <span v-else-if="bisaSusulan(s)" class="block text-[10px] text-slate-400">dihitung 0</span>
                        </div>
                    </td>
                    <td data-label="Pindah Tab" class="md:text-center">
                        <button
                            v-if="s.pindah > 0"
                            type="button"
                            class="tag !rounded-full !px-3 hover:opacity-80"
                            :class="ujian.batas_pindah && s.pindah >= ujian.batas_pindah ? 'bg-rose-500 text-white' : 'bg-amber-100 text-amber-700'"
                            @click="$emit('log', s)"
                        >{{ s.pindah }}x</button>
                        <span v-else class="text-slate-300">0</span>
                    </td>
                </tr>
                <tr v-if="!siswa.length">
                    <td :colspan="ujian.ada_essay ? 7 : 6">
                        <div class="empty-state w-full">
                            <p class="text-sm font-semibold text-slate-600">Tidak ada siswa pada filter ini</p>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>