<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({ akun: Object, siswa: { type: Object, default: null } });

const foto = ref(props.siswa?.foto_url ?? null);
const profil = useForm({
    nama: props.akun.nama,
    email: props.akun.email ?? '',
    hp_wali: props.siswa?.hp_wali ?? '',
    alamat: props.siswa?.alamat ?? '',
    foto: null,
});
const sandi = useForm({ current_password: '', password: '', password_confirmation: '' });
const tersimpan = ref('');

function pilihFoto(e) {
    const f = e.target.files[0];
    if (!f) return;
    profil.foto = f;
    foto.value = URL.createObjectURL(f);
}

const simpan = () => {
    tersimpan.value = '';
    profil.transform((d) => ({ ...d, _method: 'patch' })).post(route('profile.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => (tersimpan.value = 'Profil berhasil disimpan.'),
    });
};

const gantiSandi = () => {
    tersimpan.value = '';
    sandi.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            sandi.reset();
            tersimpan.value = 'Kata sandi berhasil diganti.';
        },
    });
};

const input = 'mt-1 w-full rounded-xl border-slate-200 text-sm';
const label = 'block text-xs font-semibold text-slate-500';
const tombol = 'rounded-xl bg-[#873bee] px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50';
</script>

<template>
    <Head title="Profil" />

    <GuruLayout>
        <template #title>Profil Saya</template>

        <div class="mx-auto max-w-2xl space-y-5">
            <section class="flex items-center gap-4 rounded-2xl bg-gradient-to-r from-[#5b2bcb] to-[#873bee] p-6 text-white">
                <img v-if="foto" :src="foto" alt="Foto profil" class="h-20 w-20 shrink-0 rounded-full border-4 border-white/40 object-cover" />
                <span v-else class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-white/20 text-3xl font-extrabold">{{ akun.nama.charAt(0) }}</span>
                <div class="min-w-0">
                    <h2 class="truncate text-xl font-extrabold">{{ akun.nama }}</h2>
                    <p class="text-sm">{{ akun.admin ? 'Guru/Admin' : 'Siswa' }}<template v-if="siswa">, kelas {{ siswa.kelas }}</template></p>
                    <p class="text-xs opacity-80">{{ siswa ? 'NIS' : 'Username' }}: {{ siswa?.nis ?? akun.username }}</p>
                </div>
            </section>

            <p v-if="tersimpan" role="status" class="rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-700">{{ tersimpan }}</p>

            <form class="space-y-4 rounded-2xl bg-white p-5 shadow" @submit.prevent="simpan">
                <h3 class="font-bold text-slate-800">Data diri</h3>
                <label v-if="akun.admin" :class="label">Nama<input v-model="profil.nama" :class="input" required /></label>
                <label :class="label">Email<input v-model="profil.email" type="email" :class="input" required /></label>
                <template v-if="siswa">
                    <label :class="label">No. HP orang tua / wali<input v-model="profil.hp_wali" type="tel" :class="input" /></label>
                    <label :class="label">Alamat<textarea v-model="profil.alamat" rows="3" :class="input"></textarea></label>
                    <label :class="label">Foto (JPG atau PNG, maks 2 MB)<input type="file" accept="image/png,image/jpeg" class="mt-1 block text-sm" @change="pilihFoto" /></label>
                </template>
                <p v-for="(pesan, k) in profil.errors" :key="k" class="text-xs text-rose-600">{{ pesan }}</p>
                <button type="submit" :class="tombol" :disabled="profil.processing">Simpan profil</button>
            </form>

            <form class="space-y-4 rounded-2xl bg-white p-5 shadow" @submit.prevent="gantiSandi">
                <h3 class="font-bold text-slate-800">Ganti kata sandi</h3>
                <label :class="label">Kata sandi sekarang<input v-model="sandi.current_password" type="password" autocomplete="current-password" :class="input" required /></label>
                <label :class="label">Kata sandi baru<input v-model="sandi.password" type="password" autocomplete="new-password" :class="input" required /></label>
                <label :class="label">Ulangi kata sandi baru<input v-model="sandi.password_confirmation" type="password" autocomplete="new-password" :class="input" required /></label>
                <p v-for="(pesan, k) in sandi.errors" :key="k" class="text-xs text-rose-600">{{ pesan }}</p>
                <button type="submit" :class="tombol" :disabled="sandi.processing">Ganti kata sandi</button>
            </form>
        </div>
    </GuruLayout>
</template>
