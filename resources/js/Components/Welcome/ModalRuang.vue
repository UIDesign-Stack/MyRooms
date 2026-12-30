<script setup>
import { Link } from '@inertiajs/vue3';
import IlustrasiRuang from './IlustrasiRuang.vue';

defineProps({ ruang: { type: Object, required: true }, canLogin: Boolean });
defineEmits(['tutup']);
</script>

<template>
    <div class="latar" @click.self="$emit('tutup')">
        <div class="kartu" role="dialog" aria-modal="true" aria-labelledby="judul-ruang">
            <button type="button" class="tutup" aria-label="Tutup" @click="$emit('tutup')">×</button>
            <div class="gambar" :style="{ background: ruang.dalam }">
                <IlustrasiRuang :id="ruang.id" />
            </div>
            <h2 id="judul-ruang">{{ ruang.nama }}</h2>
            <p>{{ ruang.isi }}</p>
            <Link v-if="canLogin" class="tombol" :href="$page.props.auth.user ? route('dashboard') : route('login')">Masuk</Link>
        </div>
    </div>
</template>