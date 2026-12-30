<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    paginator: { type: Object, required: true },
    satuan: { type: String, default: 'data' },
});

const labelHalaman = (l) => (l.includes('Previous') ? '‹' : l.includes('Next') ? '›' : l);
</script>

<template>
    <div class="mt-4 flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
        <span v-if="paginator.total">Menampilkan {{ paginator.from }}-{{ paginator.to }} dari {{ paginator.total }} {{ satuan }}</span>
        <span v-else>Tidak ada data</span>

        <div v-if="paginator.last_page > 1" class="flex flex-wrap items-center justify-center gap-1">
            <template v-for="(l, i) in paginator.links" :key="i">
                <Link v-if="l.url" :href="l.url" preserve-state class="page-link" :class="{ 'page-link-active': l.active }">
                    {{ labelHalaman(l.label) }}
                </Link>
                <span v-else class="page-link page-link-disabled">{{ labelHalaman(l.label) }}</span>
            </template>
        </div>
    </div>
</template>