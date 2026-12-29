<script>
import { ref } from 'vue';
import axios from 'axios';

// Dipakai bersama semua halaman, sehingga hanya berlangganan sekali
const daftar = ref([]);
const belum = ref(0);
const baru = ref(null);
let pemilik = null;
let timer;

async function mulai(id) {
    if (pemilik !== id) {
        if (pemilik) window.Echo?.leave(`App.Models.User.${pemilik}`);
        pemilik = id;
        window.Echo?.private(`App.Models.User.${id}`).notification((n) => {
            daftar.value = [n, ...daftar.value].slice(0, 20);
            belum.value++;
            baru.value = n;
            clearTimeout(timer);
            timer = setTimeout(() => (baru.value = null), 5000);
        });
    }
    const { data } = await axios.get(route('notifikasi.index'));
    daftar.value = data.daftar;
    belum.value = data.belum;
}
</script>

<script setup>
import { onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const buka = ref(false);
onMounted(() => mulai(usePage().props.auth.user.id));

function toggle() {
    buka.value = !buka.value;
    if (buka.value && belum.value) {
        belum.value = 0;
        axios.post(route('notifikasi.dibaca'));
    }
}
</script>

<template>
    <div class="relative">
        <button type="button" class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-[#dcc8fb] text-[#5b2bcb]" :aria-label="`Notifikasi, ${belum} belum dibaca`" :aria-expanded="buka" @click="toggle">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 10-12 0c0 7-3 8-3 8h18s-3-1-3-8M10 21h4" />
            </svg>
            <span v-if="belum" class="absolute -right-1 -top-1 min-w-5 rounded-full bg-rose-600 px-1 text-[11px] font-bold text-white">{{ belum }}</span>
        </button>

        <div v-if="buka" class="fixed inset-x-3 top-20 z-50 max-h-[70vh] overflow-y-auto rounded-2xl border border-[#dcc8fb] bg-white shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-12 sm:w-80">
            <Link v-for="n in daftar" :key="n.id" :href="n.url" class="block border-b border-slate-100 px-4 py-3 hover:bg-[#f7f3ff]" @click="buka = false">
                <span class="block text-sm font-bold text-slate-800">{{ n.judul }}</span>
                <span class="block break-words text-xs text-slate-500">{{ n.isi }}</span>
            </Link>
            <p v-if="!daftar.length" class="py-8 text-center text-sm text-slate-400">Belum ada notifikasi.</p>
        </div>

        <Link v-if="baru" :href="baru.url" role="status" class="fixed bottom-24 right-4 z-[70] max-w-xs rounded-2xl bg-[#5b2bcb] p-4 text-white shadow-xl">
            <span class="block text-sm font-bold">{{ baru.judul }}</span>
            <span class="block text-xs">{{ baru.isi }}</span>
        </Link>
    </div>
</template>
