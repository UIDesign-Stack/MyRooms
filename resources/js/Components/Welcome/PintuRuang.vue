<script setup>
defineProps({ ruang: { type: Object, required: true }, buka: Boolean });
defineEmits(['pilih']);
</script>

<template>
    <div :class="['pintu', { buka }]" role="button" tabindex="0" :aria-expanded="buka" :aria-label="ruang.nama"
        @click="$emit('pilih')" @keydown.enter="$emit('pilih')" @keydown.space.prevent="$emit('pilih')">
        <span class="papan">{{ ruang.nama }}</span>
        <span class="dalam" :style="{ background: ruang.dalam }"></span>
        <span class="daun kiri-daun"><i></i></span>
        <span class="daun kanan-daun"><i></i></span>
    </div>
</template>