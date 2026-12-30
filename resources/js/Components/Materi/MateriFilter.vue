<script setup>
import { TIPE_MATERI } from '@/utils/materi';

defineProps({
    semesterList: { type: Array, required: true },
    mapelList: { type: Array, required: true },
    kelasList: { type: Array, required: true },
});

const semesterId = defineModel('semesterId');
const mapelId = defineModel('mapelId');
const kelasId = defineModel('kelasId');
const jenis = defineModel('jenis');
const search = defineModel('search');
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <label>
            <span class="form-label">Semester</span>
            <select v-model="semesterId" class="form-input">
                <option v-for="s in semesterList" :key="s.id" :value="s.id">{{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}</option>
            </select>
        </label>
        <label>
            <span class="form-label">Mapel</span>
            <select v-model="mapelId" class="form-input">
                <option value="">Semua</option>
                <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.nama }}</option>
            </select>
        </label>
        <label>
            <span class="form-label">Kelas</span>
            <select v-model="kelasId" class="form-input">
                <option value="">Semua</option>
                <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}</option>
            </select>
        </label>
        <label>
            <span class="form-label">Jenis</span>
            <select v-model="jenis" class="form-input">
                <option value="">Semua</option>
                <option v-for="(tipe, key) in TIPE_MATERI" :key="key" :value="key">{{ tipe.label }}</option>
            </select>
        </label>
        <label class="sm:col-span-2 lg:col-span-1">
            <span class="form-label">Cari</span>
            <input v-model="search" type="text" placeholder="Judul materi..." class="form-input" />
        </label>
    </div>
</template>