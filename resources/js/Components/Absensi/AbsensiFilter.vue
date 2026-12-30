<script setup>
defineProps({ semesterList: { type: Array, required: true } });

const semesterId = defineModel('semesterId');
const search = defineModel('search');
const status = defineModel('status');
</script>

<template>
    <div class="mt-5 grid gap-3 sm:grid-cols-3 lg:flex lg:items-end">
        <label class="lg:w-56">
            <span class="form-label">Semester</span>
            <select v-model="semesterId" class="form-input">
                <option v-for="s in semesterList" :key="s.id" :value="s.id">
                    {{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}
                </option>
            </select>
        </label>
        <label class="lg:w-64">
            <span class="form-label">Cari</span>
            <input v-model="search" type="text" placeholder="Kelas atau mapel..." class="form-input" />
        </label>
        <label class="lg:w-44">
            <span class="form-label">Absen hari ini</span>
            <select v-model="status" class="form-input">
                <option value="">Semua</option>
                <option value="sudah">Sudah</option>
                <option value="belum">Belum</option>
            </select>
        </label>
    </div>
</template>