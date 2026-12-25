<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

// Karakter memejamkan mata selama kolom kata sandi aktif
const tutupMata = ref(false);
// Saat mengisi email, bola mata mengikuti panjang tulisan
const lirik = computed(() => Math.min(form.email.length, 24) / 4 - 3);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Masuk" />

    <div class="latar">
        <main class="kartu">
            <div class="text-center">
                <!-- Logo MyRooms: ruang kelas berpintu terbuka dengan topi wisuda -->
                <svg viewBox="0 0 96 96" class="mx-auto h-16 w-16" role="img" aria-label="Logo MyRooms">
                    <rect width="96" height="96" rx="26" fill="#4f46e5" />
                    <path d="M22 46L48 28l26 18v30H22z" fill="#fff" />
                    <path d="M40 76V54l18 5v17z" fill="#f59e0b" />
                    <circle cx="53" cy="67" r="2" fill="#fff" />
                    <path d="M48 10l26 11-26 11-26-11z" fill="#1e1b4b" />
                    <path d="M70 23v13" stroke="#fbbf24" stroke-width="3" stroke-linecap="round" />
                    <circle cx="70" cy="38" r="3.5" fill="#fbbf24" />
                </svg>
                <h1 class="mt-3 text-3xl font-extrabold text-slate-800">My<span class="text-indigo-600">Rooms</span></h1>
                <p class="mt-1 text-sm text-slate-500">Masuk ke ruang belajarmu</p>
            </div>

            <div v-if="status" class="mt-4 text-sm font-medium text-green-600">
                {{ status }}
            </div>

            <svg viewBox="0 0 160 130" class="mx-auto mt-4 h-32" :class="{ tutup: tutupMata }" aria-hidden="true">
                <path d="M36 130q4-34 44-34t44 34z" fill="#4f46e5" />
                <circle cx="80" cy="62" r="40" fill="#fcd9b6" />
                <path d="M40 58q0-40 40-40t40 40q-18-4-26-20-18 20-54 20z" fill="#3f2a1d" />

                <!-- Mata terbuka -->
                <g class="mata">
                    <circle cx="64" cy="64" r="9" fill="#fff" />
                    <circle cx="96" cy="64" r="9" fill="#fff" />
                    <g class="bola" :style="{ transform: `translateX(${lirik}px)` }">
                        <circle cx="64" cy="66" r="4.5" fill="#1f2937" />
                        <circle cx="96" cy="66" r="4.5" fill="#1f2937" />
                    </g>
                </g>
                <!-- Mata memejam -->
                <path class="pejam" d="M55 64q9 8 18 0M87 64q9 8 18 0" fill="none" stroke="#1f2937" stroke-width="3.5" stroke-linecap="round" />

                <path class="senyum" d="M68 82q12 10 24 0" fill="none" stroke="#9a3412" stroke-width="3.5" stroke-linecap="round" />
            </svg>

            <form class="mt-2" @submit.prevent="submit">
                <div>
                    <InputLabel for="email" value="Email" />
                    <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required autofocus autocomplete="username" />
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
</template>

<style scoped>
.latar {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 1.25rem;
    background: radial-gradient(rgb(255 255 255 / 0.18) 1.5px, transparent 2px) 0 0 / 24px 24px, linear-gradient(135deg, #312e81, #7c3aed);
}
.kartu {
    width: 100%;
    max-width: 24rem;
    padding: 2rem;
    background: #fff;
    border-radius: 1.5rem;
    box-shadow: 0 24px 60px rgb(0 0 0 / 0.3);
}
.bola { transition: transform 0.15s; }
.mata { transform-box: fill-box; transform-origin: center; transition: transform 0.18s ease, opacity 0.18s; }
.pejam { opacity: 0; transition: opacity 0.18s; }
.tutup .mata { transform: scaleY(0.05); opacity: 0; }
.tutup .pejam { opacity: 1; }
@media (prefers-reduced-motion: reduce) { .bola, .mata, .pejam { transition: none; } }

.masuk {
    width: 100%;
    margin-top: 1.5rem;
    padding: 0.75rem;
    font-weight: 700;
    color: #fff;
    background: #4f46e5;
    border-radius: 0.75rem;
}
.masuk:hover { background: #4338ca; }
.masuk:disabled { opacity: 0.5; }
</style>