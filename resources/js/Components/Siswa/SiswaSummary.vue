<script setup>
defineProps({ ringkas: { type: Object, required: true } });

const ITEMS = [
    { key: 'total', label: 'Total siswa', color: 'text-slate-800' },
    { key: 'laki', label: 'Laki-laki', color: 'text-indigo-600' },
    { key: 'perempuan', label: 'Perempuan', color: 'text-violet-600' },
    { key: 'kelas', label: 'Kelas', color: 'text-amber-600' },
];
</script>

<template>
    <div class="grid grid-cols-2 gap-2 sm:gap-4 lg:grid-cols-4">
        <div v-for="item in ITEMS" :key="item.key" class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value" :class="item.color">{{ ringkas[item.key] }}</div>
            {{ item.label }}
        </div>
    </div>
</template>