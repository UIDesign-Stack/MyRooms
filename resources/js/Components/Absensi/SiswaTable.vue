<script setup>
defineProps({ siswa: Array, submitted: Boolean });
defineEmits(['status']);

const OPSI = [
    { value: 'hadir', label: 'Hadir', accent: 'accent-emerald-500', text: '!text-emerald-600', row: '' },
    { value: 'izin', label: 'Izin', accent: 'accent-amber-500', text: '!text-amber-600', row: 'bg-amber-50/50' },
    { value: 'sakit', label: 'Sakit', accent: 'accent-sky-500', text: '!text-sky-600', row: 'bg-sky-50/50' },
    { value: 'alpa', label: 'Alpa', accent: 'accent-rose-500', text: '!text-rose-600', row: 'bg-rose-50/50' },
];

const warnaBaris = (status) => OPSI.find((o) => o.value === status)?.row;
const perluAlasan = (s) => s.status === 'izin' || s.status === 'sakit';
</script>

<template>
    <div class="mt-5 overflow-x-auto">
        <table class="data-table data-table-absen">
            <thead>
                <tr>
                    <th class="w-12">No</th>
                    <th>NIS</th>
                    <th>Nama</th>
                    <th v-for="o in OPSI" :key="o.value" class="w-16 text-center" :class="o.text">{{ o.label }}</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(s, i) in siswa" :key="s.id" :class="warnaBaris(s.status)">
                    <td class="cell-full !hidden text-slate-400 md:!table-cell">{{ i + 1 }}</td>
                    <td data-label="NIS" class="cell-full font-mono text-slate-600">{{ s.nis }}</td>
                    <td class="cell-full font-medium text-slate-800">{{ s.nama }}</td>
                    <td v-for="o in OPSI" :key="o.value" :data-label="o.label" class="cell-radio">
                        <input
                            type="radio"
                            :name="'status-' + s.id"
                            :aria-label="`${o.label} untuk ${s.nama}`"
                            :checked="s.status === o.value"
                            class="size-6 cursor-pointer md:size-5"
                            :class="o.accent"
                            @change="$emit('status', s, o.value)"
                        />
                    </td>
                    <td class="cell-full">
                        <input
                            v-if="perluAlasan(s)"
                            v-model="s.alasan"
                            type="text"
                            maxlength="255"
                            :placeholder="s.status === 'izin' ? 'Alasan izin (wajib)' : 'Keterangan sakit (wajib)'"
                            class="form-input !py-1.5"
                            :class="{ '!border-rose-300': submitted && !s.alasan?.trim() }"
                        />
                        <span v-else class="hidden text-slate-300 md:inline">-</span>
                    </td>
                </tr>
                <tr v-if="!siswa.length">
                    <td colspan="8" class="cell-full">
                        <p class="w-full py-10 text-center text-sm font-semibold text-slate-600">Siswa tidak ditemukan</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>