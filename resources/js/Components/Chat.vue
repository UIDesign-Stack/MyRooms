<script>
import { ref, computed, nextTick } from 'vue';
import axios from 'axios';

// Keadaan dipakai bersama agar chat tetap terbuka saat pindah halaman
const buka = ref(false);
const kontak = ref([]);
const lawan = ref(null);
const pesan = ref([]);
const kotak = ref(null);
const online = ref(new Set());
const mengetik = ref({}); // id pengirim => timer
const berhenti = (id) => {
    clearTimeout(mengetik.value[id]);
    delete mengetik.value[id];
};
let pemilik = null;

const keBawah = () => nextTick(() => kotak.value && (kotak.value.scrollTop = kotak.value.scrollHeight));
const muatKontak = async () => (kontak.value = (await axios.get(route('chat.kontak'))).data);

async function mulai(id) {
    if (pemilik !== id) {
        pemilik = id;
        buka.value = false;
        lawan.value = null;
        window.Echo?.join('online')
            .here((u) => (online.value = new Set(u.map((x) => x.id))))
            .joining((u) => (online.value = new Set([...online.value, u.id])))
            .leaving((u) => (online.value = new Set([...online.value].filter((i) => i !== u.id))));
        window.Echo?.private(`App.Models.User.${id}`).listen('.mengetik', ({ dari }) => {
            clearTimeout(mengetik.value[dari]);
            mengetik.value[dari] = setTimeout(() => berhenti(dari), 3000);
            if (lawan.value?.id === dari) keBawah();
        });
        window.Echo?.private(`App.Models.User.${id}`).listen('.pesan', (p) => {
            berhenti(p.dari);
            if (buka.value && lawan.value?.id === p.dari) {
                pesan.value.push(p);
                keBawah();
                axios.post(route('chat.dibaca', p.dari));
                return;
            }
            const k = kontak.value.find((x) => x.id === p.dari);
            if (!k) return muatKontak();
            k.belum++;
            k.urut = p.id;
            kontak.value = [...kontak.value].sort((a, b) => b.urut - a.urut);
        });
    }
    await muatKontak();
}
</script>

<script setup>
import { onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';

const saya = usePage().props.auth.user.id;
const cari = ref('');
const teks = ref('');
const mengirim = ref(false);
const galat = ref('');
const total = computed(() => kontak.value.reduce((a, k) => a + k.belum, 0));
const hanyaOnline = ref(false);
const jumlahOnline = computed(() => kontak.value.filter((k) => online.value.has(k.id)).length);
// Yang online di atas, sisanya tetap menurut percakapan terbaru
const tampil = computed(() => kontak.value
    .filter((k) => k.nama.toLowerCase().includes(cari.value.toLowerCase()) && (!hanyaOnline.value || online.value.has(k.id)))
    .sort((a, b) => online.value.has(b.id) - online.value.has(a.id)));

onMounted(() => mulai(saya));

async function pilih(k) {
    lawan.value = k;
    pesan.value = [];
    galat.value = '';
    teks.value = '';
    const { data } = await axios.get(route('chat.riwayat', k.id));
    if (lawan.value?.id !== k.id) return;
    pesan.value = data;
    k.belum = 0;
    keBawah();
}

// Sinyal dikirim paling sering sekali tiap 2 detik
let terakhirSinyal = 0;
function sinyalMengetik() {
    if (!teks.value.trim() || Date.now() - terakhirSinyal < 2000) return;
    terakhirSinyal = Date.now();
    axios.post(route('chat.mengetik', lawan.value.id)).catch(() => {});
}

async function kirim() {
    const isi = teks.value.trim();
    if (!isi || mengirim.value) return;
    mengirim.value = true;
    galat.value = '';
    try {
        const { data } = await axios.post(route('chat.kirim', lawan.value.id), { isi });
        pesan.value.push(data);
        teks.value = '';
        keBawah();
    } catch {
        galat.value = 'Pesan gagal dikirim.';
    } finally {
        mengirim.value = false;
    }
}
</script>

<template>
    <div class="fixed bottom-4 right-4 z-[55]">
        <div v-if="buka" class="fixed inset-x-3 bottom-20 flex h-[70vh] flex-col overflow-hidden rounded-2xl border border-[#dcc8fb] bg-white shadow-2xl sm:inset-x-auto sm:right-4 sm:h-[28rem] sm:w-80">
            <header class="flex items-center gap-3 bg-[#873bee] px-4 py-3 text-white">
                <button v-if="lawan" type="button" class="text-sm underline" @click="lawan = null; muatKontak()">Kembali</button>
                <div class="min-w-0 flex-1">
                    <strong class="block truncate text-sm">{{ lawan ? lawan.nama : 'Chat' }}</strong>
                    <span v-if="lawan" class="block text-[11px]">{{ mengetik[lawan.id] ? 'sedang mengetik...' : online.has(lawan.id) ? 'Online' : 'Offline' }}</span>
                </div>
                <button type="button" aria-label="Tutup chat" class="text-xl leading-none" @click="buka = false">×</button>
            </header>

            <template v-if="!lawan">
                <input v-model="cari" type="search" placeholder="Cari nama..." class="m-2 rounded-xl border-slate-200 text-sm" />
                <label class="flex items-center gap-2 px-4 pb-2 text-xs font-semibold text-slate-500">
                    <input v-model="hanyaOnline" type="checkbox" class="rounded border-slate-300 text-[#873bee]" />
                    Hanya yang online ({{ jumlahOnline }})
                </label>
                <ul class="min-h-0 flex-1 overflow-y-auto">
                    <li v-for="k in tampil" :key="k.id">
                        <button type="button" class="flex w-full items-center gap-3 border-b border-slate-100 px-4 py-3 text-left hover:bg-[#f7f3ff]" @click="pilih(k)">
                            <span class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#ece0ff] font-bold text-[#5b2bcb]">
                                {{ k.nama.charAt(0) }}
                                <span v-if="online.has(k.id)" class="absolute bottom-0 right-0 h-3 w-3 rounded-full border-2 border-white bg-emerald-500" role="img" aria-label="Online"></span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-700">{{ k.nama }}</span>
                                <span v-if="mengetik[k.id]" class="block text-xs text-emerald-600">sedang mengetik...</span>
                            </span>
                            <span v-if="k.belum" class="rounded-full bg-rose-600 px-2 text-xs font-bold text-white">{{ k.belum }}</span>
                        </button>
                    </li>
                </ul>
            </template>

            <template v-else>
                <div ref="kotak" class="min-h-0 flex-1 space-y-2 overflow-y-auto bg-[#f7f3ff] p-3">
                    <p v-if="!pesan.length" class="text-center text-xs text-slate-400">Belum ada pesan.</p>
                    <div v-for="p in pesan" :key="p.id" class="flex" :class="p.dari === saya ? 'justify-end' : 'justify-start'">
                        <div class="max-w-[80%] rounded-2xl px-3 py-2 text-sm" :class="p.dari === saya ? 'bg-[#873bee] text-white' : 'bg-white text-slate-800 shadow'">
                            <p class="whitespace-pre-wrap break-words">{{ p.isi }}</p>
                            <p class="mt-1 text-right text-[10px] opacity-70">{{ p.jam }}</p>
                        </div>
                    </div>
                    <div v-if="mengetik[lawan.id]" class="titik" role="status" aria-label="Sedang mengetik"><i></i><i></i><i></i></div>
                </div>
                <p v-if="galat" class="px-3 pt-1 text-xs text-rose-600">{{ galat }}</p>
                <form class="flex gap-2 border-t border-slate-100 p-2" @submit.prevent="kirim">
                    <textarea v-model="teks" rows="1" maxlength="2000" placeholder="Tulis pesan..." aria-label="Pesan" class="flex-1 resize-none rounded-xl border-slate-200 text-sm" @keydown.enter.exact.prevent="kirim" @input="sinyalMengetik"></textarea>
                    <button type="submit" class="rounded-xl bg-[#873bee] px-4 text-sm font-bold text-white disabled:opacity-50" :disabled="mengirim || !teks.trim()">Kirim</button>
                </form>
            </template>
        </div>

        <button type="button" class="relative flex h-14 w-14 items-center justify-center rounded-full bg-[#873bee] text-white shadow-xl" :aria-label="`Chat, ${total} pesan belum dibaca`" :aria-expanded="buka" @click="buka = !buka">
            <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12a8 8 0 01-8 8H4l2-3a8 8 0 1115-5z" />
            </svg>
            <span v-if="total" class="absolute -right-1 -top-1 min-w-5 rounded-full bg-rose-600 px-1 text-xs font-bold">{{ total }}</span>
        </button>
    </div>
</template>

<style scoped>
.titik { display: inline-flex; gap: 4px; padding: 0.75rem 1rem; background: #fff; border-radius: 1rem; box-shadow: 0 1px 3px rgb(0 0 0 / 0.1); }
.titik i { width: 7px; height: 7px; background: #873bee; border-radius: 50%; animation: lompat 1s infinite ease-in-out; }
.titik i:nth-child(2) { animation-delay: 0.15s; }
.titik i:nth-child(3) { animation-delay: 0.3s; }
@keyframes lompat { 50% { transform: translateY(-5px); opacity: 0.4; } }
@media (prefers-reduced-motion: reduce) { .titik i { animation: none; } }
</style>
