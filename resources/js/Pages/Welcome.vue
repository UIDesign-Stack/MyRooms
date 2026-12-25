<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({ canLogin: Boolean, canRegister: Boolean, laravelVersion: String, phpVersion: String });

const rumah = { dinding: '#b7a5ee', lantai: '#e8b98a' };
const jalanan = { dinding: '#f7b98f', lantai: '#f7b98f' };
// kamar tidur, mandi, ganti baju, sarapan, 3 rintangan, gerbang, kelas
const adegan = [rumah, { ...rumah, lantai: '#dcd3fa' }, rumah, rumah, rumah, jalanan, jalanan, jalanan,
    { dinding: '#ffd9ae', lantai: '#8c4466' }, { dinding: '#c4eeda', lantai: '#f0a06e' }];
const jendela = [60, 405, 255, 215, 40]; // posisi x jendela kaca tiap ruangan
const N = adegan.length;
// orang dewasa di tiap adegan: pamitan (4) dan sambutan guru (8)
const orang = {
    4: [{ x: 205, pria: true, baju: '#3b82c4', arah: -1 }, { x: 395, baju: '#e8708a', kerudung: '#7b5cb8', arah: 1 }],
    8: [{ x: 400, baju: '#9c6b43', arah: 1, guru: true }],
};
// teman sekelas: posisi, warna rambut atau kerudung
const teman = [[150, 262, '#3a241b'], [450, 262, '#fff', true], [66, 358, '#fff', true], [534, 358, '#8a4b25']];
const warna = ['#ff5d73', '#ffc94d', '#2fc4a8', '#8d7be0'];
const batas = (x) => Math.max(0, Math.min(x, 1));

const jalur = ref(null);
const memuat = ref(true);
const prolog = 'Awal perjalananmu menuju mimpi indahmu'.split(' ');
let jeda = 0;
function mulai() {
    clearTimeout(jeda);
    memuat.value = false;
    document.body.style.overflow = '';
}
const t = ref(0); // 0..N, sepenuhnya mengikuti scroll, jadi otomatis bisa mundur
const babak = computed(() => Math.min(Math.floor(t.value), N - 1));
const f = computed(() => t.value - babak.value);
const pos = computed(() => Math.min(babak.value + batas((f.value - 0.45) / 0.55), N - 1));
const duduk = computed(() => Math.abs(pos.value - 3) < 0.06 || pos.value > N - 1.1);
const satuan = ref(500);
// anak melompat saat rintangan (y=460) melewati kakinya
const lompat = computed(() => [5, 6].reduce((h, i) => {
    const titik = 90 / satuan.value;
    const d = (pos.value - i - titik) / Math.min(titik, 0.14);
    return Math.abs(d) < 1 ? Math.cos((d * Math.PI) / 2) * 80 : h;
}, 0));
const jalan = computed(() => pos.value % 1 > 0.01);
const ayun = computed(() => (jalan.value ? Math.sin(pos.value * 30) * 14 : 0));
const malam = computed(() => 1 - batas(t.value / 1.5));
const baju = computed(() => (pos.value < 0.9 ? '#6fb3ee' : pos.value < 1.8 ? '#f4a9bd' : '#fff'));
const celana = computed(() => (pos.value < 0.9 ? '#3b7fd1' : pos.value < 1.8 ? '#f4a9bd' : '#b3263e'));
const hujan = computed(() => batas(Math.min((t.value - 0.6) / 0.4, (2.3 - t.value) / 0.4)));
const mandi = computed(() => Math.abs(pos.value - 1) < 0.06);
// benda kiri dan kanan meluncur masuk dengan kecepatan berbeda (efek parallax)
const geser = (i, arah, laju = 1) => `translate(${arah * Math.abs(i - pos.value) * 420 * laju} 0)`;

let raf = 0;
let tujuan = 0;
function gerak() {
    const selisih = tujuan - t.value;
    t.value = Math.abs(selisih) < 0.002 ? tujuan : t.value + selisih * 0.14;
    raf = t.value === tujuan ? 0 : requestAnimationFrame(gerak);
}
function gulir() {
    satuan.value = window.innerHeight / Math.min(window.innerWidth / 600, window.innerHeight / 500);
    const r = jalur.value.getBoundingClientRect();
    tujuan = batas(-r.top / (r.height - window.innerHeight)) * N;
    if (!raf) raf = requestAnimationFrame(gerak);
}
onMounted(() => {
    window.scrollTo(0, 0);
    document.body.style.overflow = 'hidden';
    jeda = setTimeout(mulai, 5000);
    gulir();
    window.addEventListener('scroll', gulir, { passive: true });
    window.addEventListener('resize', gulir);
});
onBeforeUnmount(() => {
    mulai();
    cancelAnimationFrame(raf);
    window.removeEventListener('scroll', gulir);
    window.removeEventListener('resize', gulir);
});
</script>

<template>
    <Head title="MyRooms">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;700&display=swap" />
    </Head>
    <div ref="jalur" class="jalur">
        <Transition name="buka">
            <div v-if="memuat" class="prolog" role="status">
                <span v-for="n in 40" :key="n" class="bintang" :style="{ left: `${(n * 37) % 100}%`, top: `${(n * 53) % 100}%`, animationDelay: `${(n % 9) * 0.25}s` }"></span>
                <svg class="langit" viewBox="0 0 300 170" aria-hidden="true">
                    <g class="bulan"><path d="M160 25a55 55 0 1 0 45 82a46 46 0 0 1-45-82z" fill="#fff3b0" /></g>
                    <path class="jejak" d="M20 145Q90 60 150 110T285 40" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" />
                    <path class="pesawat" d="M-16-10L18 0l-34 10 8-10z" fill="#ff8fa8" />
                    <g fill="#8d7be0"><path class="awan" d="M55 150q5-30 35-22q18-28 48-4q30-8 34 26z" /></g>
                </svg>
                <p class="pesan" :aria-label="prolog.join(' ')">
                    <span v-for="(k, n) in prolog" :key="n" aria-hidden="true" :style="{ animationDelay: `${0.6 + n * 0.35}s` }">{{ k }}</span>
                </p>
                <div class="muat"><i></i></div>
                <button type="button" @click="mulai">Lewati</button>
            </div>
        </Transition>
        <div class="layar">
            <div class="dunia" :style="{ transform: `translateY(${-pos * 100}%)` }">
                <section v-for="(a, i) in adegan" :key="i" :style="{ background: i && i < N - 1 ? `linear-gradient(${adegan[i - 1].lantai}, ${a.dinding} 22%)` : a.dinding }">
                    <svg v-if="i >= 5 && i < 8" class="setapak" viewBox="0 0 600 500" preserveAspectRatio="none">
                        <path d="M250 0C250 125 320 125 320 250S250 375 250 500H355C355 375 425 375 425 250S355 125 355 0Z" fill="#fff0cf" />
                    </svg>
                    <svg viewBox="0 0 600 500">
                        <rect v-if="i < 5 || i > 7" x="-2000" :y="i < 5 ? 300 : 230" width="4600" height="2000" :fill="a.lantai" />
                        <g v-if="i < 5">
                            <path v-for="n in 30" :key="n" :d="`M${n * 90 - 1100} 0v300`" stroke="#fff" stroke-width="26" opacity=".12" />
                            <path d="M-2000 300h4600" stroke="#fff" stroke-width="12" />
                            <path d="M-2000 345h4600M-2000 410h4600M-2000 485h4600" stroke="#000" stroke-width="2" opacity=".1" />
                            <path v-if="i === 1" d="M-2000 220h4600v74h-4600z" fill="#dcd3fa" opacity=".8" />
                            <!-- kaca transparan: malam, hujan, pelangi, cerah -->
                            <g :transform="`translate(${jendela[i]} 25)`">
                                <rect width="170" height="120" rx="14" fill="#8fd8f7" />
                                <rect width="170" height="120" rx="14" fill="#14122e" :opacity="malam" />
                                <rect width="170" height="120" rx="14" fill="#5d6785" :opacity="hujan" />
                                <g :opacity="malam"><path d="M128 18a20 20 0 1 0 18 30 17 17 0 0 1-18-30z" fill="#fff3b0" /><path d="M30 30h.1M60 55h.1M90 22h.1M40 85h.1M105 70h.1" stroke="#fff" stroke-width="5" stroke-linecap="round" /></g>
                                <circle cx="130" cy="38" r="19" fill="#ffc94d" :opacity="(1 - malam) * (1 - hujan)" />
                                <path v-if="i === 2" d="M20 115a65 65 0 0 1 130 0" fill="none" stroke="#ff8fa8" stroke-width="9" opacity=".8" />
                                <g :opacity="hujan"><path v-for="n in 9" :key="n" class="air" :d="`M${n * 17} 12l-8 96`" /></g>
                                <g fill="#fff" :opacity="1 - malam"><path d="M22 62q4-22 26-14q18-18 32 4q20 0 16 16H30q-12 0-8-6z" /></g>
                                <path d="M14 70L70 12M24 100l90-90" stroke="#fff" stroke-width="8" opacity=".18" />
                                <path d="M85 0v120M0 60h170" stroke="#fff" stroke-width="5" />
                                <rect width="170" height="120" rx="14" fill="none" stroke="#fff" stroke-width="10" />
                            </g>
                        </g>

                        <template v-if="i === 0">
                            <ellipse cx="300" cy="405" rx="170" ry="32" fill="#7fdcf2" />
                            <g :transform="geser(i, -1)">
                                <path d="M75 232v72M195 232v72" stroke="#a85d5d" stroke-width="12" stroke-linecap="round" />
                                <rect x="55" y="220" width="160" height="22" rx="11" fill="#c97b6b" />
                                <rect x="105" y="182" width="58" height="40" rx="8" fill="#38305f" /><circle cx="134" cy="202" r="6" fill="#fff" />
                                <path d="M75 220q-12-30 10-32t12 32z" fill="#ffc94d" />
                            </g>
                            <g :transform="geser(i, 1, 1.4)">
                                <circle cx="485" cy="185" r="55" fill="#fff3b0" :opacity="malam * 0.3" />
                                <path d="M485 205v40" stroke="#38305f" stroke-width="6" /><path d="M462 170q23-12 46 0l12 38q-35 12-70 0z" fill="#ffc94d" />
                                <rect x="450" y="242" width="70" height="62" rx="18" fill="#c97b6b" /><circle cx="485" cy="272" r="5" fill="#fff" />
                            </g>
                            <path d="M212 215v-65q0-45 88-45t88 45v65z" fill="#8d7be0" />
                            <rect x="220" y="170" width="160" height="200" rx="28" fill="#fff" />
                            <rect x="252" y="163" width="96" height="48" rx="24" fill="#fff3b0" />
                            <g v-if="pos < 0.15" :transform="f > 0.22 ? 'translate(0 -18)' : ''">
                                <circle cx="300" cy="198" r="28" fill="#ffd2b8" />
                                <path d="M270 202q-8-42 30-40q10-14 18-4q-8 0-7 6q26 8 19 40q-13-4-17-22q-16 15-36 7q-1 8-7 13z" fill="#5b3a78" />
                                <path :d="f > 0.22 ? 'M289 199v4M311 199v4M292 212q8 8 16 0' : 'M283 201q5 5 10 0M307 201q5 5 10 0M295 215q5 3 10 0'" stroke="#2d2350" stroke-width="3.5" stroke-linecap="round" fill="none" />
                                <path d="M279 210h.1M321 210h.1" stroke="#ff8f9d" stroke-width="8" stroke-linecap="round" />
                            </g>
                            <path :transform="f > 0.22 ? 'translate(0 18)' : ''" d="M215 228q22-14 43 0t42 0t42 0t43 0v112q0 22-24 22H239q-24 0-24-22z" fill="#ff7f6e" />
                            <path d="M245 275h.1M300 300h.1M352 270h.1M260 330h.1M345 330h.1" stroke="#ffc9c0" stroke-width="14" stroke-linecap="round" />
                            <path d="M222 365v14M378 365v14" stroke="#8d7be0" stroke-width="16" stroke-linecap="round" />
                            <text v-if="f <= 0.22 && babak === 0" x="392" y="150" font-size="26" font-weight="700" fill="#fff">Z z z</text>
                        </template>

                        <template v-else-if="i === 1">
                            <g :transform="geser(i, -1)"><path d="M60 80h130v80H60z" fill="#aab4b6" stroke="#44515a" stroke-width="4" /><path d="M70 260h100v90H70z" fill="#8d7be0" /><path d="M65 240h110v24H65z" fill="#f5efc5" /><ellipse cx="120" cy="248" rx="30" ry="7" fill="#7fdcf2" /></g>
                            <g :transform="geser(i, 1, 1.3)"><path d="M420 370h130q0 55-45 55h-40q-45 0-45-55z" fill="#cfd4d0" /><ellipse cx="485" cy="370" rx="68" ry="12" fill="#7fdcf2" stroke="#fff" stroke-width="7" /></g>

                        </template>

                        <template v-else-if="i === 2">
                            <g :transform="geser(i, -1)"><path d="M50 90h170v230H50z" fill="#999" /><path d="M62 130h146M62 210h146M62 280h146" stroke="#eee" stroke-width="6" /><path d="M80 134v55M105 134v55M130 134v55" stroke="#f3eea6" stroke-width="16" /><path d="M75 215h50v60H75zM140 245h55v30h-55z" fill="#7fdcf2" /></g>
                            <g :transform="geser(i, 1, 1.3)"><path d="M460 200h50l10 40h-70z" fill="#f7f3e8" /><path d="M485 240v110M460 350h50" stroke="#aaa" stroke-width="5" /></g>
                        </template>

                        <template v-else-if="i === 3">
                            <g v-if="!duduk" :transform="geser(i, -1)"><path d="M50 250h170v18H50zM65 268h12v90H65zM193 268h12v90h-12z" fill="#a85d5d" /><ellipse cx="110" cy="243" rx="35" ry="9" fill="#fff" /><circle cx="110" cy="236" r="10" fill="#f4b63f" /><path d="M165 210h25v40h-25z" fill="#fff" /></g>
                            <g :transform="geser(i, 1, 1.3)"><path d="M420 120h100v230H420z" fill="#dfe8ea" /><path d="M420 200h100M435 150v30M435 220v50" stroke="#8aa" stroke-width="5" /></g>
                        </template>

                        <template v-else-if="i === 4">
                            <rect x="240" y="95" width="120" height="208" rx="60" fill="#fff" />
                            <path d="M250 300V155a50 50 0 0 1 100 0v145z" fill="#ffd9ae" />
                            <circle cx="300" cy="175" r="22" fill="#ffc94d" /><path d="M250 270q50-50 100 0v30H250z" fill="#8c4466" />
                            <ellipse cx="300" cy="385" rx="75" ry="18" fill="#c97b6b" />
                        </template>

                        <template v-else-if="i < 8">
                            <g v-for="d in [-1, 1]" :key="d" :transform="geser(i, d, 0.6)">
                                <g :transform="`translate(300 0) scale(${d} 1)`">
                                    <path d="M150 270L260 80L370 270zM300 270L440 60L580 270zM510 270L650 90L800 270z" fill="#e58f7c" />
                                    <path d="M260 80l110 190h-80zM440 60l140 210H480zM650 90l150 180h-105z" fill="#c96f72" />
                                    <g v-for="n in 11" :key="n" :transform="`translate(${150 + n * 55} ${n % 2 ? 249 : 252}) scale(${n % 2 ? 0.7 : 0.6})`">
                                        <path d="M0-100l22 36h-9l26 38h-13l29 40h-110l29-40h-13l26-38h-9zM-5 14h10v16h-10z" fill="#9a4a68" />
                                    </g>
                                    <g v-for="n in 8" :key="'d' + n" :transform="`translate(${145 + n * 75} ${(i === 7 ? 385 : 455) - 30})`">
                                        <path d="M0-100l22 36h-9l26 38h-13l29 40h-110l29-40h-13l26-38h-9zM-5 14h10v16h-10z" fill="#3a1f45" />
                                    </g>
                                </g>
                            </g>
                            <g class="burung" fill="none" stroke="#3a1f45" stroke-width="3" stroke-linecap="round"><path d="M80 70q10-12 20 0q10-12 20 0M135 95q8-9 15 0q8-9 15 0M430 55q10-12 20 0q10-12 20 0" /></g>
                            <g v-if="i === 5">
                                <path d="M205 462q10-34 80-24q70-18 105 12q20 34-60 34q-110 12-125-22z" fill="#4bbce8" />
                                <path d="M240 458q30-14 60-6M310 474q30 4 50-10" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" />
                            </g>
                            <g v-else-if="i === 6">
                                <path d="M205 445q95-16 190 4q18 18 0 34q-95 14-190-4q-20-18 0-34z" fill="#a85d5d" />
                                <ellipse cx="392" cy="466" rx="14" ry="18" fill="#ffd9a8" stroke="#a85d5d" stroke-width="5" />
                                <path d="M250 445q-4-30 22-30q0 24-22 30" fill="#2fae7a" />
                            </g>
                            <g v-else>
                                <path d="M-2000 395h4600v100h-4600z" fill="#6d6a8a" />
                                <path v-for="n in 6" :key="n" :d="`M${205 + n * 26} 402v86`" stroke="#fff" stroke-width="14" />
                                <g :transform="`translate(${300 + (t - 7.22) * 2200} 440)`">
                                    <path d="M-85 20v-30q0-12 20-14q15-36 60-36t55 36q35 4 35 24v20z" fill="#ff5d73" />
                                    <path d="M-45-26q10-24 38-24v24zM3-50q28 2 36 24H3z" fill="#bfe9ff" />
                                    <g fill="#38305f" stroke="#fff" stroke-width="6"><circle cx="-45" cy="22" r="18" /><circle cx="48" cy="22" r="18" /></g>
                                </g>
                            </g>
                        </template>

                        <template v-else-if="i === 8">
                            <circle cx="520" cy="60" r="58" fill="#ffc94d" opacity=".3" /><circle class="kepala" cx="520" cy="60" r="32" fill="#ffc22e" />
                            <path d="M-600 270l330-160 190 100 180-140 190 170 210-150 170 120 180-80 250 140z" fill="#e58f7c" />
                            <path d="M100 70l190 170h-90zM500 90l170 120-60 40z" fill="#c96f72" />
                            <path v-for="n in 34" :key="'c' + n" :d="`M${n * 40 - 420} 185l18 36h-8l22 44h-64l22-44h-8z`" fill="#9a4a68" />
                            <path d="M-2000 263h4600v2000h-4600z" fill="#8c4466" />
                            <path d="M263 265h74l18 2000H250z" fill="#ffe0a3" />
                            <g fill="#fff" opacity=".85"><path d="M40 70q5-30 35-22q20-28 45 0q30 0 25 22zM440 50q5-24 28-17q18-22 38 1q25 0 20 16z" /></g>
                            <path d="M115 265V150q0-20 20-20h330q20 0 20 20v115z" fill="#fff3df" />
                            <path d="M100 138q30-55 110-55h180q80 0 110 55q-25 12-50 0q-25 12-50 0H200q-25 12-50 0q-25 12-50 0z" fill="#ff7f6e" />
                            <path d="M230 265V105q0-20 10-28q30-70 60-70t60 70q10 8 10 28v160z" fill="#ffc94d" />
                            <path d="M222 88q38-6 52-58q26-26 52 0q14 52 52 58q-20 14-40 2q-38 16-76 0q-20 12-40-2z" fill="#8d7be0" />
                            <path class="bendera" d="M300 12v-48q22-10 44 0t30 0v24q-14 10-30 0t-44 0" fill="#ff5d73" stroke="#4b3f8f" stroke-width="3" />
                            <circle cx="300" cy="105" r="22" fill="#fff" stroke="#4b3f8f" stroke-width="5" /><path d="M300 92v13l10 6" fill="none" stroke="#4b3f8f" stroke-width="4" stroke-linecap="round" />
                            <path d="M135 220v-35a22 22 0 0 1 44 0v35zM185 220v-35a22 22 0 0 1 44 0v35zM371 220v-35a22 22 0 0 1 44 0v35zM421 220v-35a22 22 0 0 1 44 0v35z" fill="#7fdcf2" stroke="#4b3f8f" stroke-width="4" />
                            <rect x="248" y="138" width="104" height="28" rx="14" fill="#fff" /><text x="300" y="158" text-anchor="middle" font-size="18" font-weight="800" fill="#4b3f8f">SEKOLAH</text>
                            <path d="M263 265v-55a37 37 0 0 1 74 0v55z" fill="#4b3f8f" />
                            <g v-for="s in [-1, 1]" :key="s" :transform="geser(i, s)">
                                <path :d="`M${300 + s * 72} 325q${s * 60}-18 ${s * 120} 0t${s * 130} 0`" fill="none" stroke="#e9738f" stroke-width="9" />
                                <path v-for="n in 8" :key="n" :d="`M${300 + s * (50 + n * 32) - 9} 355v${n % 2 ? -52 : -64}q9-18 18 0v${n % 2 ? 52 : 64}q-9 7-18 0z`" fill="#fff" stroke="#e9738f" stroke-width="3" />
                                <path :transform="`translate(${300 + s * 75} 355)`" d="M-24 8c-18-28 14-38 22-22c8-24 42-6 26 22z" fill="#2fae7a" />
                            </g>
                            </template>

                        <template v-else>
                            <path d="M150 50h300v140H150z" fill="#27586b" stroke="#8b5a3c" stroke-width="10" />
                            <text x="300" y="125" text-anchor="middle" font-size="26" fill="#fff">Selamat pagi!</text>
                            <g v-for="([x, y, w, hijab], n) in teman" :key="n" :transform="geser(i, x < 300 ? -1 : 1, 1.2)">
                                <g :transform="`translate(${x} ${y})`">
                                    <rect x="-30" y="-30" width="60" height="68" rx="14" fill="#c97b6b" />
                                    <!-- kaki tersambung ke pinggang -->
                                    <path v-if="hijab" d="M-21 8h42l6 42q-27 8-54 0z" fill="#b3263e" />
                                    <path v-else d="M-21 8h42l-3 46h-13l-5-30-5 30h-13z" fill="#b3263e" />
                                    <path d="M-12 55h-5M12 55h5" stroke="#38305f" stroke-width="10" stroke-linecap="round" />
                                    <!-- lengan atas di balik hijab -->
<path d="M-18-20L-28 1M18-20L28 1" fill="none" stroke="#b6c2d9" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M-18-20L-28 1M18-20L28 1" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" />
                                    <g class="kepala" :style="{ animationDelay: `${-n * 0.6}s` }">
                                        <path d="M-22 8v-28q0-14 22-14t22 14V8z" fill="#fff" stroke="#b6c2d9" stroke-width="2" />
                                        <path d="M-4-28h8l3 24-7 7-7-7z" fill="#b3263e" />
                                        <path v-if="hijab" d="M-25-55q0-29 25-29t25 29q0 17 7 30q-14 13-32 16q-18-3-32-16q7-13 7-30z" fill="#fff" stroke="#b6c2d9" stroke-width="2" />
                                        <ellipse cy="-53" :rx="hijab ? 17 : 21" :ry="hijab ? 19 : 22" fill="#ffd2b8" />
                                        <path v-if="!hijab" d="M-23-54q-5-30 23-30t23 28q-10-2-15-13q-12 11-31 15z" :fill="w" />
                                        <g fill="#2d2350"><ellipse cx="-8" cy="-53" rx="3" ry="4" /><ellipse cx="8" cy="-53" rx="3" ry="4" /></g>
                                        <path d="M-13-45h.1M13-45h.1" stroke="#ff8f9d" stroke-width="6" stroke-linecap="round" />
                                        <path d="M-6-43q6 6 12 0" fill="none" stroke="#8a3b4a" stroke-width="2.5" stroke-linecap="round" />
                                    </g>
                                    <path d="M-48 6h96v12h-96z" fill="#a85d5d" />
                                    <path d="M-42 18h8v40h-8zM34 18h8v40h-8z" fill="#a85d5d" />
                                    <!-- lengan bawah bersandar di meja -->
                                    <path d="M-28 1L-10 4M28 1L10 4" fill="none" stroke="#b6c2d9" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M-28 1L-10 4M28 1L10 4" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M-8 4h.1M8 4h.1" stroke="#ffd2b8" stroke-width="11" stroke-linecap="round" />
                                </g>
                            </g>
                        </template>
                        <g v-for="o in orang[i]" :key="o.x" :transform="`translate(${o.x} 268)`">
                            <ellipse cy="103" rx="38" ry="7" opacity=".2" />
                            <path d="M-12 100h-7M12 100h7" stroke="#38305f" stroke-width="11" stroke-linecap="round" />
                            <path v-if="o.pria" d="M-21 16h42l-3 84h-13l-5-60-5 60h-13z" fill="#38305f" />
                            <path v-else d="M-21 16h42l13 78q-34 12-68 0z" :fill="o.guru ? '#7a4f30' : '#8c4466'" />

                            <!-- lengan digambar menyatu dengan bahu, warnanya sama dengan baju -->
                            <g fill="none" :stroke="o.baju" stroke-width="14" stroke-linecap="round" stroke-linejoin="round">
                                <path v-if="!o.guru" :d="`M${-o.arah * 17}-36L${-o.arah * 25}-12L${-o.arah * 25} 14`" />
                                <g class="lambai" :style="{ transformOrigin: `${o.arah * (o.guru ? -17 : 17)}px -36px` }">
                                    <path :d="`M${o.arah * (o.guru ? -17 : 17)}-36L${o.arah * (o.guru ? -35 : 35)}-16L${o.arah * (o.guru ? -43 : 43)}-46`" />
                                    <circle :cx="o.arah * (o.guru ? -44 : 44)" cy="-55" r="8" fill="#f6c3a0" stroke="none" />
                                </g>
                            </g>
                            <circle v-if="!o.guru" :cx="-o.arah * 25" cy="21" r="7" fill="#f6c3a0" />

                            <path d="M-22-36q0-13 13-14h18q13 1 13 14l-1 56h-42z" :fill="o.baju" />
                            <path d="M-21 17h42" stroke="#0003" stroke-width="4" />
                            <path v-if="!o.guru" :d="`M${-o.arah * 20}-30L${-o.arah * 20} 12`" stroke="#0002" stroke-width="2" />

                            <template v-if="o.guru">
                                <path d="M17-36L27-8" fill="none" :stroke="o.baju" stroke-width="14" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M-25-80q0-40 25-40t25 40q0 20 2 28q-8 18-27 25q-19-7-27-25q2-8 2-28z" fill="#4a2a22" />
                                <path d="M-22-54q22 22 44 0" fill="none" stroke="#6b4033" stroke-width="3" stroke-linecap="round" />
                                <ellipse cy="-79" rx="19" ry="23" fill="#f8cba8" />
                                <path d="M-13-89q6-4 11 0M2-89q5-4 11 0" fill="none" stroke="#3b231a" stroke-width="2" stroke-linecap="round" />
                                <g class="mata" fill="#3b231a"><ellipse cx="-8" cy="-81" rx="3.5" ry="4.5" /><ellipse cx="8" cy="-81" rx="3.5" ry="4.5" /></g>
                                <path d="M-6-68q6 6 12 0" fill="none" stroke="#a8455a" stroke-width="2.5" stroke-linecap="round" />
                                <path d="M-16-14h26v32h-26z" fill="#c8872f" stroke="#f4ead8" stroke-width="3" />
                                <path d="M27-8L5 10" fill="none" :stroke="o.baju" stroke-width="14" stroke-linecap="round" stroke-linejoin="round" />
                                <circle cx="1" cy="12" r="7.5" fill="#f6c3a0" />
                            </template>
                            <template v-else>
                                <path v-if="o.kerudung" d="M-25-78q0-38 25-38t25 38q0 20 5 28q-12 16-30 22q-18-6-30-22q5-8 5-28z" :fill="o.kerudung" />
                                <ellipse cy="-78" rx="20" ry="24" fill="#f6c3a0" />
                                <path v-if="o.pria" d="M-22-80q-4-30 24-28t20 28q-8-2-12-14q-12 10-32 14z" fill="#2d2350" />
                                <path v-if="o.pria" d="M-7-57h14v9h-14z" fill="#f6c3a0" />
                                <path d="M-11-80q4-4 8 0M3-80q4-4 8 0M-6-66q6 5 12 0" fill="none" :stroke="o.pria ? '#2d2350' : '#8a2f4a'" stroke-width="3" stroke-linecap="round" />
                            </template>
                        </g>
                    </svg>
                </section>
            </div>

            <svg class="tokoh" viewBox="0 0 600 500" aria-hidden="true">
                <g v-if="pos >= 0.15" :transform="`translate(300 ${290 - lompat})`">
                    <ellipse :cy="82 + lompat" rx="34" ry="7" opacity=".18" />
                    <path v-if="duduk" d="M-42 40v-75q0-16 16-16h52q16 0 16 16v75z" fill="#a85d5d" />
                    <rect v-if="pos >= 3.5" x="-37" y="-24" width="74" height="60" rx="26" fill="#17a398" />
                    <g fill="none" stroke-linecap="round">
                        <path :d="`M-10 30q-5 20 ${-2 - ayun / 3} ${42 + ayun / 4}M10 30q5 20 ${2 - ayun / 3} ${42 - ayun / 4}`" :stroke="celana" stroke-width="16" />
                        <path :d="`M${-14 - ayun / 3} ${76 + ayun / 4}h-7M${14 - ayun / 3} ${76 - ayun / 4}h7`" stroke="#38305f" stroke-width="13" />
                        <path :d="`M-17-15q-22 12 ${-17 + ayun} 36M17-15q22 12 ${17 + ayun} 36`" :stroke="mandi ? '#ffd2b8' : baju" stroke-width="12" />
                    </g>
                    <g fill="#ffd2b8"><circle :cx="-34 + ayun" cy="23" r="7" /><circle :cx="34 + ayun" cy="23" r="7" /></g>
                    <path d="M-20-22q20-10 40 0q8 28 3 55q-23 9-46 0q-5-27 3-55z" :fill="mandi ? '#ffd2b8' : baju" />
                    <path v-if="pos >= 1.8" d="M-14-23l14 10 14-10M0-13q9 24 0 34q-9-10 0-34" fill="#ff5d73" stroke="#fff" stroke-width="3" stroke-linejoin="round" />
                    <g class="kepala">
                        <path d="M-32-52q0-34 32-34t32 34q0 32-32 32t-32-32z" fill="#ffd2b8" />
                        <path d="M-34-48q-8-46 34-46q10-16 20-5q-9 0-8 7q28 9 22 46q-14-4-18-24q-18 17-40 8q-1 10-10 14z" fill="#5b3a78" />
                        <g class="mata" fill="#2d2350"><ellipse cx="-12" cy="-50" rx="4" ry="6" /><ellipse cx="12" cy="-50" rx="4" ry="6" /></g>
                        <g fill="#ff8f9d" opacity=".6"><ellipse cx="-21" cy="-39" rx="6" ry="4" /><ellipse cx="21" cy="-39" rx="6" ry="4" /></g>
                        <path d="M-8-38q8 12 16 0z" fill="#b8455f" />
                    </g>
                    <path v-if="duduk" d="M-68 16q68-10 136 0v12h-136zM-54 28q-6 30-4 58h12l6-58zM54 28q6 30 4 58h-12l-6-58z" fill="#a85d5d" />
                    <g v-if="duduk && pos < 4"><ellipse cx="-22" cy="14" rx="26" ry="7" fill="#fff" /><circle cx="-22" cy="11" r="8" fill="#ffc94d" /><path d="M22-8h18v24H22z" fill="#fff" stroke="#bfe9ff" stroke-width="3" /></g>
                </g>
                <g v-if="mandi">
                    <path d="M205 100q95-12 190 0" fill="none" stroke="#7b6fc4" stroke-width="7" stroke-linecap="round" />
                    <g class="tirai" fill="#ff9fb8">
                        <path d="M208 102h54q-8 70-28 125q30 60 34 160q-16 14-30 0q-14 14-30 0q6-90 22-160q-20-55-22-125z" />
                        <path d="M392 102h-54q8 70 28 125q-30 60-34 160q16 14 30 0q14 14 30 0q-6-90-22-160q20-55 22-125z" />
                        <path d="M225 108q0 70 9 119q-12 75-14 160M375 108q0 70-9 119q12 75 14 160" fill="none" stroke="#e9738f" stroke-width="5" />
                        <path d="M218 227h32M350 227h32" stroke="#ffd34e" stroke-width="10" stroke-linecap="round" />
                    </g>
                    <path d="M352 100v45q0-20-52-14" fill="none" stroke="#8fa0b8" stroke-width="8" stroke-linecap="round" />
                    <path d="M278 140q22-30 44 0z" fill="#8fa0b8" />
                    <path v-for="n in 9" :key="n" class="air" :style="{ animationDelay: `${-n * 0.13}s` }" :d="`M${268 + n * 6.4} 144l${(n - 5) * 3} 150`" />
                    <g fill="#fff" stroke="#bfe9ff" stroke-width="2"><circle cx="282" cy="212" r="11" /><circle cx="300" cy="204" r="15" /><circle cx="319" cy="213" r="10" /></g>
                    <path d="M235 312h130q0 70-45 72h-40q-45-2-45-72z" fill="#8d7be0" />
                    <path d="M265 384l-8 12M335 384l8 12" stroke="#ffd34e" stroke-width="9" stroke-linecap="round" />
                    <g fill="#fff"><circle v-for="n in 8" :key="n" class="busa" :style="{ animationDelay: `${n * 0.2}s` }" :cx="224 + n * 17" :cy="n % 2 ? 310 : 304" :r="n % 2 ? 15 : 19" /></g>
                </g>
            </svg>

            <header>
                <div class="merek">
                    <svg viewBox="0 0 96 96" width="34" height="34" aria-hidden="true"><rect width="96" height="96" rx="30" fill="#4f46e5" /><path d="M22 46L48 28l26 18v30H22z" fill="#fff" /><path d="M40 76V58q8-9 16 0v18z" fill="#ffc94d" /><path d="M48 10l26 11-26 11-26-11z" fill="#38305f" /></svg>
                    MyRooms
                </div>
                <nav v-if="canLogin">
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')">Dashboard</Link>
                    <template v-else>
                        <Link v-if="canRegister" :href="route('register')">Daftar</Link>
                        <Link :href="route('login')">Masuk</Link>
                    </template>
                </nav>
            </header>

            <div class="info">
                <template v-if="babak === 0">
                    <h1 aria-label="Bangun tidur"><span v-for="(h, n) in 'Bangun tidur'" :key="n" aria-hidden="true" :style="{ animationDelay: `${n * 0.04}s`, color: warna[n % warna.length] }">{{ h }}</span></h1>
                    <div class="ajak"><span class="tetikus"></span>Scroll ke bawah untuk membangunkanku</div>
                </template>
                <Link v-if="babak === N - 1 && canLogin" class="tombol" :href="$page.props.auth.user ? route('dashboard') : route('login')">Masuk ke kelasku</Link>
            </div>
        </div>
    </div>
</template>

<style scoped>
:global(body) { margin: 0; }
.jalur { height: 1450vh; font-family: Fredoka, system-ui, sans-serif; color: #1e1b3a; }
.layar { position: sticky; top: 0; height: 100vh; height: 100dvh; overflow: hidden; }
.dunia, .tokoh { position: absolute; inset: 0; width: 100%; height: 100%; }
section { position: relative; height: 100%; overflow: hidden; }
section svg { position: relative; display: block; width: 100%; height: 100%; overflow: visible; }
section svg.setapak { position: absolute; top: 0; left: 50%; translate: -50% 0; width: min(100%, 120vh); width: min(100%, 120dvh); }
.tokoh { pointer-events: none; }
header { position: absolute; inset: 0 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; padding: 1rem clamp(0.75rem, 3vw, 2rem); font-weight: 700; }
.merek, nav { display: flex; align-items: center; gap: 0.5rem; padding: 0.4rem; border-radius: 1rem; background: #ffffffa6; border: 1px solid #fff; backdrop-filter: blur(8px); color: #38305f; }
.merek { padding-right: 1rem; font-size: 1.25rem; }
nav a { padding: 0.45rem 1.1rem; border-radius: 0.7rem; color: #38305f; text-decoration: none; }
nav a:hover { background: #eeecff; }
nav a:last-child { background: #4f46e5; color: #fff; }
nav a:focus-visible { outline: 3px solid #ffc94d; outline-offset: 2px; }
.info { position: absolute; left: 1rem; right: 1rem; bottom: 1rem; text-align: center; }
h1 { margin: 0; font-size: clamp(2rem, 6vw, 3.5rem); line-height: 1.1; white-space: pre-wrap; }
h1 span { display: inline-block; white-space: pre; -webkit-text-stroke: 8px #38305f; paint-order: stroke fill; animation: loncat 0.5s cubic-bezier(.3, 1.8, .5, 1) both; }
.ajak { display: flex; flex-direction: column-reverse; align-items: center; gap: 0.4rem; margin-top: 0.5rem; color: #38305f; font-size: 1.15rem; font-weight: 700; }
.tetikus { width: 24px; height: 36px; border: 3px solid #38305f; border-radius: 14px; position: relative; }
.tetikus::after { content: ''; position: absolute; left: 7px; top: 5px; width: 4px; height: 8px; border-radius: 2px; background: #38305f; animation: turun 1.2s infinite; }
.air { stroke: #2bb8ee; stroke-width: 4; stroke-linecap: round; stroke-dasharray: 9 16; animation: jatuh 0.45s linear infinite; }
.busa, .kepala { animation: napas 2s ease-in-out infinite alternate; }
.pohon, .tirai, .bendera { transform-box: fill-box; transform-origin: 50% 100%; animation: goyang 3s ease-in-out infinite alternate; }
.tirai { transform-origin: 50% 0; animation-name: kibas; }
.bendera { transform-origin: 0 50%; }
.mata { transform-box: fill-box; transform-origin: center; animation: kedip 4s infinite; }
.lambai { transform-origin: -20px -32px; animation: lambai 0.6s ease-in-out infinite alternate; }
@keyframes lambai { from { transform: rotate(-7deg); } to { transform: rotate(9deg); } }
.burung { animation: terbang 7s ease-in-out infinite alternate; }
@keyframes terbang { to { transform: translate(60px, -18px); } }
@keyframes loncat { from { opacity: 0; transform: translateY(30px) rotate(-12deg); } }
@keyframes turun { to { transform: translateY(12px); opacity: 0; } }
@keyframes jatuh { to { stroke-dashoffset: -25; } }
@keyframes napas { to { transform: translateY(3px); } }
@keyframes goyang { from { transform: rotate(-3deg); } to { transform: rotate(3deg); } }
@keyframes kibas { to { transform: scaleX(1.02); } }
@keyframes kedip { 0%, 92%, 100% { transform: scaleY(1); } 95% { transform: scaleY(0.1); } }
@media (prefers-reduced-motion: reduce) { .layar * { animation: none !important; } }
.tombol { display: inline-block; margin-top: 0.5rem; padding: 0.5rem 1rem; border-radius: 0.75rem; background: #4f46e5; color: #fff; font-weight: 800; }
.prolog { position: fixed; inset: 0; z-index: 20; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1.25rem; padding: 1.5rem; overflow: hidden; background: linear-gradient(#14122e, #38305f 65%, #8c4466); color: #fff; text-align: center; }
.bintang { position: absolute; width: 4px; height: 4px; border-radius: 50%; background: #fff; animation: kelip 1.4s ease-in-out infinite alternate; }
.langit { width: min(22rem, 85vw); overflow: visible; }
.bulan { animation: ayunan 2.5s ease-in-out infinite alternate; }
.awan { animation: ayunan 3s ease-in-out -1s infinite alternate; }
.jejak { stroke-dasharray: 2 12; animation: alir 0.8s linear infinite; }
.pesawat { offset-path: path('M20 145Q90 60 150 110T285 40'); animation: terbangi 4.6s ease-in-out both; }
.pesan { display: flex; flex-wrap: wrap; justify-content: center; gap: 0 0.5em; max-width: 34rem; margin: 0; font-size: clamp(1.6rem, 5vw, 2.6rem); font-weight: 700; }
.pesan span { animation: muncul 0.7s cubic-bezier(.3, 1.6, .5, 1) both; }
.muat { width: min(16rem, 70vw); height: 10px; border-radius: 99px; background: #fff3; overflow: hidden; }
.muat i { display: block; height: 100%; border-radius: 99px; background: #ffc94d; transform-origin: left; animation: isi 4.8s linear both; }
.prolog button { border: 1px solid #fff8; border-radius: 0.7rem; padding: 0.4rem 1.1rem; background: transparent; color: #fff; font: inherit; cursor: pointer; }
.buka-leave-active { transition: opacity 0.8s, transform 0.8s; }
.buka-leave-to { opacity: 0; transform: scale(1.15); }
@keyframes kelip { from { opacity: 0.2; transform: scale(0.6); } }
@keyframes ayunan { to { transform: translateY(8px); } }
@keyframes alir { to { stroke-dashoffset: -14; } }
@keyframes terbangi { from { offset-distance: 0%; } to { offset-distance: 100%; } }
@keyframes muncul { from { opacity: 0; transform: translateY(24px); } }
@keyframes isi { from { transform: scaleX(0); } }
@media (prefers-reduced-motion: reduce) { .prolog * { animation: none !important; } }
</style>