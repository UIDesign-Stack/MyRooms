<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({ token: String, undangan: { type: Object, default: null } });

const form = useForm({ email: props.undangan?.email ?? '', password: '', password_confirmation: '' });
const kirim = () => form.post(route('undangan.daftar', props.token), {
    onFinish: () => form.reset('password', 'password_confirmation'),
});
const input = 'mt-1 w-full rounded-xl border-slate-200';
</script>

<template>
    <Head title="Daftar Akun" />

    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-[#5b2bcb] to-[#873bee] p-5">
        <main class="w-full max-w-sm rounded-3xl bg-white p-8 shadow-2xl">
            <h1 class="text-center text-2xl font-extrabold text-slate-800">My<span class="text-[#873bee]">Rooms</span></h1>

            <form v-if="undangan" class="mt-4 space-y-4" @submit.prevent="kirim">
                <p class="text-center text-sm text-slate-600">Halo <strong>{{ undangan.nama }}</strong>, buat akunmu.</p>
                <p class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500">{{ undangan.peran === 'siswa' ? 'NIS' : 'Username' }}: <strong>{{ undangan.username }}</strong></p>
                <label class="block text-sm text-slate-600">Email<input v-model="form.email" type="email" autocomplete="email" :class="input" required /></label>
                <label class="block text-sm text-slate-600">Kata sandi<input v-model="form.password" type="password" autocomplete="new-password" :class="input" required /></label>
                <label class="block text-sm text-slate-600">Ulangi kata sandi<input v-model="form.password_confirmation" type="password" autocomplete="new-password" :class="input" required /></label>
                <p v-for="(pesan, k) in form.errors" :key="k" class="text-xs text-rose-600">{{ pesan }}</p>
                <button type="submit" class="w-full rounded-xl bg-[#873bee] py-3 font-bold text-white disabled:opacity-50" :disabled="form.processing">Daftar</button>
            </form>

            <div v-else class="mt-4 text-center text-sm text-slate-600">
                <p>Tautan ini tidak berlaku atau sudah dipakai. Minta tautan baru ke guru.</p>
                <Link :href="route('login')" class="mt-4 inline-block font-bold text-[#873bee]">Ke halaman masuk</Link>
            </div>
        </main>
    </div>
</template>
