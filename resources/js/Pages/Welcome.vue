<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import ModalRuang from '@/Components/Welcome/ModalRuang.vue';
import PintuRuang from '@/Components/Welcome/PintuRuang.vue';
import '../../css/welcome.css';

defineProps({ canLogin: Boolean, canRegister: Boolean, laravelVersion: String, phpVersion: String });

// Sesuaikan nama dan keterangan ruangan dengan fitur MyRooms.
// Urutan di sini juga menjadi urutan pintu di HP dan urutan tombol Tab.
const RUANG = [
    { id: 'kelas', nama: 'Ruang Kelas', isi: 'Lihat kelas dan pelajaranmu.', dinding: 'kiri', dalam: '#c4eeda' },
    { id: 'tugas', nama: 'Ruang Tugas', isi: 'Cek tugas yang harus dikerjakan.', dinding: 'belakang', dalam: '#ffe3a8' },
    { id: 'nilai', nama: 'Ruang Nilai', isi: 'Pantau hasil belajarmu.', dinding: 'kanan', dalam: '#ffd3dc' },
];

const terbuka = ref(null);
const aktif = computed(() => RUANG.find((r) => r.id === terbuka.value));
const pilih = (id) => (terbuka.value = terbuka.value === id ? null : id);
const tutup = () => (terbuka.value = null);
const tekan = (e) => e.key === 'Escape' && tutup();

onMounted(() => window.addEventListener('keydown', tekan));
onBeforeUnmount(() => window.removeEventListener('keydown', tekan));
</script>

<template>
    <Head title="MyRooms">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;700;800&display=swap" />
    </Head>

    <div class="welcome">
        <header>
            <div class="merek">
                <img src="/images/myrooms-icon.svg" alt="" width="62" height="42" />
                <span>My<b>Rooms</b></span>
            </div>
            <nav v-if="canLogin">
                <Link v-if="$page.props.auth.user" :href="route('dashboard')">Dashboard</Link>
                <Link v-else class="utama" :href="route('login')">Masuk</Link>
            </nav>
        </header>

        <main>
            <h1>Mau ke ruangan mana?</h1>

            <div class="ruangan">
                <div class="lantai"></div>
                <div v-for="r in RUANG" :key="r.id" :class="['dinding', r.dinding]">
                    <PintuRuang :ruang="r" :buka="terbuka === r.id" @pilih="pilih(r.id)" />
                </div>
            </div>

            <div class="keterangan" aria-live="polite">
                <p v-if="!aktif">Ketuk salah satu pintu untuk membukanya.</p>
            </div>

            <ModalRuang v-if="aktif" :ruang="aktif" :can-login="canLogin" @tutup="tutup" />
        </main>
    </div>
</template>