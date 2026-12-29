<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

defineProps({ kelasList: Array, daftar: Array, hasil: { type: Object, default: null } });

const form = useForm({ peran: 'siswa', nama: '', username: '', kelas_id: '', jenis_kelamin: 'L', email: '' });
const undang = () => form.post(route('admin.undangan.store'), {
    preserveScroll: true,
    onSuccess: () => form.reset('nama', 'username', 'email'),
});
const ulang = (u) => router.post(route('admin.undangan.ulang', u.id));
const batal = (u) => window.confirm(`Batalkan undangan ${u.nama}?`) && router.delete(route('admin.undangan.destroy', u.id), { preserveScroll: true });
const salin = (e) => {
    e.target.select();
    navigator.clipboard?.writeText(e.target.value);
};
const input = 'mt-1 w-full rounded-xl border-slate-200 text-sm';
const label = 'text-xs font-semibold text-slate-500';
</script>

<template>
    <Head title="Undangan" />

    <GuruLayout>
        <template #title>Undangan</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <div v-if="hasil" class="rounded-2xl border border-emerald-300 bg-emerald-50 p-4">
                <p class="text-sm font-bold text-emerald-800">{{ hasil.pesan }}</p>
                <input :value="hasil.tautan" readonly aria-label="Tautan undangan" class="mt-2 w-full rounded-lg border-emerald-200 text-sm" @click="salin" />
            </div>

            <form class="grid gap-3 rounded-2xl bg-white p-5 shadow sm:grid-cols-2" @submit.prevent="undang">
                <label :class="label">Undang sebagai
                    <select v-model="form.peran" :class="input">
                        <option value="siswa">Siswa</option>
                        <option value="admin">Guru/Admin (akses penuh)</option>
                    </select>
                </label>
                <label :class="label">Nama<input v-model="form.nama" :class="input" required /></label>
                <label :class="label">{{ form.peran === 'siswa' ? 'NIS' : 'Username' }}<input v-model="form.username" :class="input" required /></label>
                <label :class="label">Kirim ke email (boleh kosong)<input v-model="form.email" type="email" :class="input" /></label>
                <template v-if="form.peran === 'siswa'">
                    <label :class="label">Kelas
                        <select v-model="form.kelas_id" :class="input" required>
                            <option value="">Pilih kelas</option>
                            <option v-for="k in kelasList" :key="k.id" :value="k.id">{{ k.nama }}</option>
                        </select>
                    </label>
                    <label :class="label">Jenis kelamin
                        <select v-model="form.jenis_kelamin" :class="input">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </label>
                </template>
                <p v-for="(pesan, k) in form.errors" :key="k" class="text-xs text-rose-600 sm:col-span-2">{{ pesan }}</p>
                <button type="submit" class="rounded-xl bg-[#873bee] py-2.5 text-sm font-bold text-white disabled:opacity-50 sm:col-span-2" :disabled="form.processing">
                    {{ form.processing ? 'Memproses...' : 'Buat undangan' }}
                </button>
            </form>

            <h2 class="text-sm font-bold text-slate-600">Menunggu pendaftaran ({{ daftar.length }})</h2>
            <ul class="divide-y divide-slate-100 rounded-2xl bg-white shadow">
                <li v-for="u in daftar" :key="u.id" class="flex flex-wrap items-center gap-3 px-5 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-slate-800">{{ u.nama }}</p>
                        <p class="break-all text-xs text-slate-500">{{ u.peran === 'siswa' ? `Siswa ${u.kelas}` : 'Guru/Admin' }}, {{ u.username }}<template v-if="u.email">, {{ u.email }}</template></p>
                        <p v-if="u.kedaluwarsa" class="text-xs text-rose-600">Sudah kedaluwarsa</p>
                    </div>
                    <button type="button" class="text-xs font-bold text-[#5b2bcb]" @click="ulang(u)">Kirim ulang</button>
                    <button type="button" class="text-xs font-bold text-rose-600" @click="batal(u)">Batalkan</button>
                </li>
                <li v-if="!daftar.length" class="py-8 text-center text-sm text-slate-400">Belum ada undangan.</li>
            </ul>
        </div>
    </GuruLayout>
</template>
