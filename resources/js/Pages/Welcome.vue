<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({ canLogin: Boolean, canRegister: Boolean, laravelVersion: String, phpVersion: String });

// Sesuaikan nama dan keterangan ruangan dengan fitur MyRooms
const ruang = [
    { id: 'kelas', nama: 'Ruang Kelas', isi: 'Lihat kelas dan pelajaranmu.', dinding: 'kiri', dalam: '#c4eeda' },
    { id: 'tugas', nama: 'Ruang Tugas', isi: 'Cek tugas yang harus dikerjakan.', dinding: 'belakang', dalam: '#ffe3a8' },
    { id: 'nilai', nama: 'Ruang Nilai', isi: 'Pantau hasil belajarmu.', dinding: 'kanan', dalam: '#ffd3dc' },
];
const dinding = ['belakang', 'kiri', 'kanan'];
const terbuka = ref(null);
const pilih = (id) => (terbuka.value = terbuka.value === id ? null : id);
const aktif = computed(() => ruang.find((r) => r.id === terbuka.value));
const tekan = (e) => e.key === 'Escape' && (terbuka.value = null);
onMounted(() => window.addEventListener('keydown', tekan));
onBeforeUnmount(() => window.removeEventListener('keydown', tekan));
</script>

<template>
    <Head title="MyRooms">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;700;800&display=swap" />
    </Head>

    <div class="halaman">
        <header>
            <div class="merek">
                <img src="/images/myrooms-icon.svg" alt="" width="62" height="42" />
                <span>My<b>Rooms</b></span>
            </div>
            <nav v-if="canLogin">
                <Link v-if="$page.props.auth.user" :href="route('dashboard')">Dashboard</Link>
                <template v-else>
                    <Link class="utama" :href="route('login')">Masuk</Link>
                </template>
            </nav>
        </header>

        <main>
            <h1>Mau ke ruangan mana?</h1>

            <div class="bingkai">
                <div class="ruangan">
                    <div class="lantai"></div>
                    <div v-for="d in dinding" :key="d" :class="['dinding', d]">
                        <template v-for="r in ruang" :key="r.id">
                            <div v-if="r.dinding === d" :class="['pintu', { buka: terbuka === r.id }]" role="button" tabindex="0"
                                :aria-expanded="terbuka === r.id" :aria-label="r.nama"
                                @click="pilih(r.id)" @keydown.enter="pilih(r.id)" @keydown.space.prevent="pilih(r.id)">
                                <span class="papan">{{ r.nama }}</span>
                                <span class="dalam" :style="{ background: r.dalam }"></span>
                                <span class="daun kiri-daun"><i></i></span>
                                <span class="daun kanan-daun"><i></i></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="keterangan" aria-live="polite">
                <p v-if="!aktif">Ketuk salah satu pintu untuk membukanya.</p>
            </div>

            <div v-if="aktif" class="latar" @click.self="terbuka = null">
                <div class="kartu" role="dialog" aria-modal="true" aria-labelledby="judul-ruang">
                    <button type="button" class="tutup" aria-label="Tutup" @click="terbuka = null">×</button>
                    <div class="gambar" :style="{ background: aktif.dalam }">
                        <svg viewBox="0 0 100 100" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                                        <g v-if="aktif.id === 'kelas'">
                                            <rect x="12" y="8" width="76" height="42" rx="3" fill="#27586b" stroke="#8b5a3c" stroke-width="4" />
                                            <text x="50" y="34" text-anchor="middle" font-size="10" fill="#fff">Halo!</text>
                                            <path d="M50 38c-14 0-19 11-19 22 0 9-5 17-9 23q28 11 56 0c-4-6-9-14-9-23 0-11-5-22-19-22z" fill="#fff" stroke="#b6c2d9" stroke-width="1.5" />
                                            <ellipse cx="50" cy="58" rx="12" ry="13" fill="#f6c3a0" />
                                            <path d="M45 56v3M55 56v3M45 64q5 4 10 0" fill="none" stroke="#2d2350" stroke-width="2" stroke-linecap="round" />
                                            <path d="M18 85h64v7H18z" fill="#a85d5d" />
                                        </g>
                                        <g v-else-if="aktif.id === 'tugas'">
                                            <rect x="24" y="14" width="52" height="68" rx="5" fill="#fff" />
                                            <rect x="38" y="9" width="24" height="11" rx="4" fill="#38305f" />
                                            <path d="M32 35l4 4 7-8M32 53l4 4 7-8" fill="none" stroke="#2fae7a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M49 37h19M49 55h19M32 70h36" stroke="#c5cbe0" stroke-width="4" stroke-linecap="round" />
                                        </g>
                                        <g v-else>
                                            <path d="M50 10l11 23 25 3-18 17 5 25-23-13-23 13 5-25-18-17 25-3z" fill="#ffc22e" stroke="#e59a00" stroke-width="3" stroke-linejoin="round" />
                                            <path d="M42 46v4M58 46v4M42 57q8 7 16 0" fill="none" stroke="#38305f" stroke-width="3" stroke-linecap="round" />
                                        </g>
                                    </svg>
                    </div>
                    <h2 id="judul-ruang">{{ aktif.nama }}</h2>
                    <p>{{ aktif.isi }}</p>
                    <Link v-if="canLogin" class="tombol" :href="$page.props.auth.user ? route('dashboard') : route('login')">Masuk</Link>
                </div>
            </div>
        </main>
    </div>
</template>

<style scoped>
:global(body) { margin: 0; }
.halaman { --d: 60vw; position: relative; height: 100vh; height: 100dvh; min-height: 30rem; overflow: hidden; font-family: 'Baloo 2', system-ui, sans-serif; color: #2d2350; background: #ece0ff; }
header { position: absolute; z-index: 2; inset: 0 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; padding: 0.6rem clamp(0.75rem, 3vw, 2rem); font-weight: 700; background: #fff; box-shadow: 0 2px 10px #2d235026; }
.merek, nav { display: flex; align-items: center; gap: 0.5rem; }
.merek { font-size: 1.5rem; font-weight: 800; }
.merek b { color: #873bee; }
nav a { padding: 0.4rem 1.1rem; border-radius: 0.7rem; color: #2d2350; text-decoration: none; }
nav a.utama, .tombol { background: #4f46e5; color: #fff; }
h1 { position: absolute; z-index: 1; left: 0; right: 0; top: 4.5rem; margin: 0; text-align: center; pointer-events: none; color: #29213b; font-size: clamp(1.8rem, 4.5vw, 3rem); font-weight: 800; line-height: 1.1; }

/* ruangan memenuhi layar, dinding dibuat tinggi sehingga tidak ada atap */
.bingkai, .ruangan { position: absolute; inset: 0; }
.ruangan { overflow: hidden; perspective: var(--d); }
.lantai, .dinding { position: absolute; box-sizing: border-box; }
.lantai { left: 0; bottom: 0; width: 100%; height: var(--d); transform-origin: bottom; transform: rotateX(90deg); background: repeating-linear-gradient(90deg, #c98a55 0 9.7vw, #a86b3f 9.7vw 10vw); }
.dinding { bottom: 0; height: 200%; transform-style: preserve-3d; border-bottom: 2.5vh solid #b99cec; }
.belakang { left: 0; width: 100%; transform: translateZ(calc(var(--d) * -1)); background: #ece0ff; }
.kiri { left: 0; width: var(--d); transform-origin: left; transform: rotateY(90deg); background: #dcc8fb; }
.kanan { right: 0; width: var(--d); transform-origin: right; transform: rotateY(-90deg); background: #dcc8fb; }

/* pintu kayu ganda */
.pintu { position: absolute; bottom: 0; width: 32vw; height: 88vh; height: 88dvh; transform-style: preserve-3d; cursor: pointer; }
.belakang .pintu { left: 0; right: 0; margin: 0 auto; width: min(48vw, 95dvh); }
.kiri .pintu { left: 5.5%; width: 43vw; }
.kanan .pintu { right: 5.5%; width: 43vw; }
.dalam, .daun { position: absolute; top: 0; bottom: 0; }
.dalam { left: 0; right: 0; border: 1.2vw solid #6b3f26; border-bottom: 0; box-shadow: inset 0 0 6vw #0004; }
.daun { width: 50%; box-sizing: border-box; background: #b5713f; border: 0.6vw solid #6b3f26; transition: transform 0.7s ease; transform: translateZ(0.2vw); }
.kiri-daun { left: 0; transform-origin: left; }
.kanan-daun { right: 0; transform-origin: right; }
.daun::before { content: ''; position: absolute; left: 24%; right: 24%; top: 8%; height: 32%; border-radius: 50%; border: 0.8vw solid #e8b073; background: #bfe9ff; }
.daun::after { content: ''; position: absolute; left: 18%; right: 18%; bottom: 8%; height: 40%; border: 0.8vw solid #8f5530; border-radius: 1vw; }
.daun i { position: absolute; top: 50%; width: 2vw; height: 2vw; border-radius: 50%; background: #ffc94d; }
.kiri-daun i { right: 8%; }
.kanan-daun i { left: 8%; }
.buka .kiri-daun { transform: translateZ(0.2vw) rotateY(-105deg); }
.buka .kanan-daun { transform: translateZ(0.2vw) rotateY(105deg); }
.papan { text-align: center; position: absolute; left: 0; right: 0; bottom: calc(100% + 1.5vw); padding: 0.5vw; border-radius: 1vw; background: #38305f; color: #fff; font-size: clamp(1rem, 3vw, 2.8rem); font-weight: 700; }
.pintu:focus-visible { outline: 1vw solid #4f46e5; }

.keterangan { position: absolute; z-index: 2; left: 0.5rem; right: 0.5rem; bottom: 0.75rem; text-align: center; font-size: 1.1rem; }
.keterangan p { width: fit-content; margin: 0.5rem auto; padding: 0.25rem 1rem; border-radius: 0.7rem; background: #fffc; }
.tombol { display: inline-block; padding: 0.4rem 1.6rem; border-radius: 0.7rem; text-decoration: none; }
a:focus-visible { outline: 3px solid #ffc94d; outline-offset: 2px; }
@media (prefers-reduced-motion: reduce) { .daun { transition: none; } }
.latar { position: fixed; inset: 0; z-index: 5; display: grid; place-items: center; padding: 1rem; background: #2d235066; animation: pudar 0.3s 0.5s both; }
.kartu { position: relative; box-sizing: border-box; width: min(22rem, 100%); max-height: 100%; overflow: auto; padding: 1rem 1rem 1.25rem; border-radius: 1.25rem; background: #fff; text-align: center; }
.gambar { border-radius: 0.75rem; padding: 0.5rem; }
.gambar svg { display: block; width: 100%; max-height: 40vh; }
.kartu h2 { margin: 0.5rem 0 0; }
.kartu p { margin: 0 0 0.75rem; }
.tutup { position: absolute; top: 0.5rem; right: 0.5rem; width: 2.25rem; height: 2.25rem; border: 0; border-radius: 50%; background: #38305f; color: #fff; font-size: 1.4rem; cursor: pointer; }
@keyframes pudar { from { opacity: 0; visibility: hidden; } }
@media (prefers-reduced-motion: reduce) { .latar { animation: none; } }
</style>