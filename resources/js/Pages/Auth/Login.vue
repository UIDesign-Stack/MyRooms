<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

defineProps({ canResetPassword: { type: Boolean }, status: { type: String } });

const form = useForm({ email: '', password: '', remember: false });

// Karakter menutup mata dengan tangan selama kolom kata sandi aktif
const tutupMata = ref(false);
// Saat mengisi email, bola mata mengikuti panjang tulisan
const lirik = computed(() => Math.min(form.email.length, 24) / 3 - 4);

const submit = () => {
    form.post(route('login'), { onFinish: () => form.reset('password') });
};
</script>

<template>
    <Head title="Masuk" />

    <div class="latar">
        <div class="wadah" :class="{ tutup: tutupMata }">
            <!-- kepala berada di belakang kartu -->
            <svg class="intip kepala" viewBox="0 0 200 130" aria-hidden="true">
                <circle cx="55" cy="76" r="10" fill="#f8c4a0" />
                <circle cx="145" cy="76" r="10" fill="#f8c4a0" />
                <rect x="54" y="30" width="92" height="100" rx="44" fill="#ffd7ba" />
                <path d="M52 72C44 30 70 18 101 19c34-1 56 18 47 55-9-5-14-15-16-25-20 16-48 19-70 12-1 6-4 9-10 11z" fill="#4a2f6e" />
                <!-- topi wisuda -->
                <path d="M72 22v14q28 12 56 0V22z" fill="#5b2bcb" />
                <path d="M100 2l52 19-52 19-52-19z" fill="#873bee" />
                <path d="M148 22v22" stroke="#ffc94d" stroke-width="3" stroke-linecap="round" />
                <circle cx="148" cy="47" r="5" fill="#ffc94d" />
                <g class="mata">
                    <ellipse cx="80" cy="72" rx="10" ry="12" fill="#fff" />
                    <ellipse cx="120" cy="72" rx="10" ry="12" fill="#fff" />
                    <g class="bola" :style="{ transform: `translateX(${lirik}px)` }">
                        <circle cx="80" cy="74" r="6" fill="#29213b" />
                        <circle cx="120" cy="74" r="6" fill="#29213b" />
                        <circle cx="82" cy="71" r="2" fill="#fff" />
                        <circle cx="122" cy="71" r="2" fill="#fff" />
                    </g>
                </g>
                <ellipse cx="70" cy="90" rx="8" ry="5" fill="#ff8f9d" opacity=".6" />
                <ellipse cx="130" cy="90" rx="8" ry="5" fill="#ff8f9d" opacity=".6" />
                <path d="M91 90q9 11 18 0z" fill="#b8455f" />
            </svg>

            <!-- lengan dan tangan berada di depan kartu -->
            <svg class="intip depan" viewBox="0 0 200 130" aria-hidden="true">
                <!-- lengan baju dipotong di tepi kartu, sehingga tampak keluar dari baliknya -->
                <clipPath id="tepi-kartu"><rect x="-20" y="-20" width="240" height="125" /></clipPath>
                <g clip-path="url(#tepi-kartu)">
                    <path class="tangan kiri" d="M18 158L52 106" fill="none" stroke="#873bee" stroke-width="22" stroke-linecap="round" />
                    <path class="tangan kanan" d="M182 158L148 106" fill="none" stroke="#873bee" stroke-width="22" stroke-linecap="round" />
                </g>
                <g v-for="x in [52, 148]" :key="x" :class="['tangan', x < 100 ? 'kiri' : 'kanan']">
                    <rect :x="x - 17" y="94" width="34" height="24" rx="12" fill="#ffd7ba" stroke="#e8a882" stroke-width="2" />
                    <path :d="`M${x - 6} 106v11M${x + 5} 106v11`" stroke="#e8a882" stroke-width="2" stroke-linecap="round" />
                </g>
            </svg>

            <main class="kartu">
                <div class="text-center">
                    <img src="/images/myrooms-icon.svg" alt="" class="mx-auto h-16 w-auto" />
                    <h1 class="mt-1 text-3xl font-extrabold judul">My<span>Rooms</span></h1>
                    <p class="mt-1 text-sm text-slate-500">Masuk ke ruang belajarmu</p>
                </div>

                <div v-if="status" class="mt-4 text-sm font-medium text-green-600">{{ status }}</div>

                <form class="mt-5" @submit.prevent="submit">
                    <div>
                        <InputLabel for="email" value="Email atau NIS" />
                        <TextInput id="email" v-model="form.email" type="text" class="mt-1 block w-full" required autofocus autocomplete="username" />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div class="mt-4">
                        <InputLabel for="password" value="Kata sandi" />
                        <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" required autocomplete="current-password" @focus="tutupMata = true" @blur="tutupMata = false" />
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <label class="mt-4 flex items-center">
                        <Checkbox v-model:checked="form.remember" name="remember" />
                        <span class="ms-2 text-sm text-gray-600">Ingat saya</span>
                    </label>

                    <button type="submit" class="masuk" :disabled="form.processing">
                        {{ form.processing ? 'Memproses...' : 'Masuk' }}
                    </button>
                </form>
            </main>
        </div>
    </div>
</template>

<style scoped>
.latar {
    display: flex;
    min-height: 100vh;
    padding: 1.25rem;
    overflow: hidden;
    /* polkadot dua ukuran, warna senada tembok welcome */
    background-color: #ece0ff;
    background-image: radial-gradient(#dcc8fb 14px, transparent 15px), radial-gradient(#b99cec 6px, transparent 7px);
    background-size: 72px 72px;
    background-position: 0 0, 36px 36px;
}
.wadah { position: relative; width: 100%; max-width: 24rem; margin: auto; padding-top: 131px; }
.intip { position: absolute; top: 0; left: 50%; width: 250px; height: 162.5px; margin-left: -125px; }
.kepala { z-index: 0; }
.depan { z-index: 2; pointer-events: none; }
.kartu { position: relative; z-index: 1; padding: 2rem; background: #fff; border-radius: 1.5rem; box-shadow: 0 20px 45px rgb(91 43 203 / 0.22); }
.judul { color: #29213b; }
.judul span { color: #873bee; }

.bola, .tangan { transition: transform 0.3s ease; }
.tutup .kiri { transform: translate(28px, -34px); }
.tutup .kanan { transform: translate(-28px, -34px); }
@media (prefers-reduced-motion: reduce) { .bola, .tangan { transition: none; } }

.masuk { width: 100%; margin-top: 1.5rem; padding: 0.75rem; font-weight: 700; color: #fff; background: #873bee; border-radius: 0.75rem; }
.masuk:hover { background: #5b2bcb; }
.masuk:disabled { opacity: 0.5; }
</style>