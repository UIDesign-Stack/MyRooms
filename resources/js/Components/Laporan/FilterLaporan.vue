<script setup>
defineProps({
    // Objek reactive milik halaman, isinya diubah langsung oleh v-model
    form: { type: Object, required: true },
    jenis: Object, semesterList: Array, kelasList: Array, mapelList: Array,
});
defineEmits(['tampil']);

const input = 'mt-1 w-full rounded-xl border-slate-200 text-sm';
const label = 'text-xs font-semibold text-slate-500';
</script>

<template>
    <div class="no-print grid gap-3 rounded-2xl bg-white p-5 shadow sm:grid-cols-3">
        <label :class="label">Jenis laporan
            <select v-model="form.jenis" :class="input" @change="$emit('tampil')">
                <option v-for="(t, k) in jenis" :key="k" :value="k">{{ t }}</option>
            </select>
        </label>

        <label :class="label">Semester
            <select v-model="form.semester_id" :class="input" @change="$emit('tampil')">
                <option v-for="s in semesterList" :key="s.id" :value="s.id">{{ s.label }}</option>
            </select>
        </label>

        <label :class="label">Kelas
            <select v-model="form.kelas_id" :class="input" @change="$emit('tampil')">
                <option :value="null">Pilih kelas</option>
                <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}</option>
            </select>
        </label>

        <label v-if="form.jenis !== 'siswa'" :class="label">Mata pelajaran
            <select v-model="form.mapel_id" :class="input" @change="$emit('tampil')">
                <option :value="null">{{ form.jenis === 'nilai' ? 'Pilih mapel' : 'Semua mapel' }}</option>
                <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.nama }}</option>
            </select>
        </label>

        <template v-if="form.jenis === 'absensi'">
            <label :class="label">Dari tanggal
                <input v-model="form.dari" type="date" :class="input" @change="$emit('tampil')" />
            </label>
            <label :class="label">Sampai tanggal
                <input v-model="form.sampai" type="date" :class="input" @change="$emit('tampil')" />
            </label>
        </template>
    </div>
</template>