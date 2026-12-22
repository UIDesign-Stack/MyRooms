<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ aktif: String });

const tabs = [
    { k: 'daftar', t: 'Daftar Ujian', r: 'admin.ujian.index' },
    { k: 'bank', t: 'Bank Soal', r: 'admin.ujian.bank' },
];
</script>

<template>
    <div style="width: fit-content; max-width: 100%; margin-bottom: 1.25rem;">
        <div class="flex gap-1 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm">
            <Link
                v-for="t in tabs"
                :key="t.k"
                :href="route(t.r)"
                class="whitespace-nowrap rounded-xl px-5 py-2 text-sm font-semibold transition"
                :class="aktif === t.k ? 'bg-indigo-600 text-white shadow' : 'text-slate-500 hover:bg-slate-50'"
            >
                {{ t.t }}
            </Link>
        </div>
    </div>
</template>
