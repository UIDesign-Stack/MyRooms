<script setup>
defineProps({ semesterList: { type: Array, required: true } });

const semesterId = defineModel('semesterId');
const search = defineModel('search');
const status = defineModel('status');
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-3 lg:flex lg:items-end">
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
            <input v-model="search" type="text" placeholder="Nama atau kode mapel..." class="form-input" />
        </label>
        <label class="lg:w-40">
            <span class="form-label">Status</span>
            <select v-model="status" class="form-input">
                <option value="">Semua</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </label>
    </div>
</template>