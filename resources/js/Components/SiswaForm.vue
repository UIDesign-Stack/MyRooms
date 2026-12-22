<script setup>
import { ref, computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    kelas: { type: Array, default: () => [] },
    siswa: { type: Object, default: null },
});

const editing = props.siswa !== null;

const form = useForm({
    nama: props.siswa?.nama ?? '',
    nis: props.siswa?.nis ?? '',
    jenis_kelamin: props.siswa?.jenis_kelamin ?? '',
    kelas_id: props.siswa?.kelas_id ?? '',
    tempat_lahir: props.siswa?.tempat_lahir ?? '',
    tanggal_lahir: props.siswa?.tanggal_lahir ?? '',
    nama_wali: props.siswa?.nama_wali ?? '',
    hp_wali: props.siswa?.hp_wali ?? '',
    alamat: props.siswa?.alamat ?? '',
    foto: null,
    hapus_foto: false,
    password: '',
    aktif: props.siswa?.aktif ?? true,
});

const fotoPreview = ref(props.siswa?.foto_url ?? null);
const pakaiNis = ref(true); // tambah: password awal = NIS
const ubahPass = ref(false); // ubah: atur ulang password
const lihatPass = ref(false);

const tampilPass = computed(() => (editing ? ubahPass.value : !pakaiNis.value));

const initials = computed(() =>
    (form.nama || 'S').split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase()
);

function pilihFoto(ev) {
    const f = ev.target.files[0];
    if (!f) return;
    form.foto = f;
    form.hapus_foto = false;
    fotoPreview.value = URL.createObjectURL(f);
}

function hapusFoto() {
    form.foto = null;
    form.hapus_foto = true;
    fotoPreview.value = null;
}

function simpan() {
    form.clearErrors();

    if (tampilPass.value && form.password.length < 8) {
        form.setError('password', 'Minimal 8 karakter');
        return;
    }
    if (!tampilPass.value) form.password = '';

    form.transform((d) => ({
        ...d,
        aktif: d.aktif ? 1 : 0,
        hapus_foto: d.hapus_foto ? 1 : 0,
        ...(editing ? { _method: 'put' } : {}),
    }));

    const opsi = { forceFormData: true, preserveScroll: true };
    editing
        ? form.post(route('admin.siswa.update', props.siswa.id), opsi)
        : form.post(route('admin.siswa.store'), opsi);
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <form class="space-y-5" @submit.prevent="simpan">

        <!-- Identitas -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="font-bold text-slate-800">Identitas Siswa</h2>
            <p class="mt-0.5 text-xs text-slate-400">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

            <div class="mt-5 flex flex-col gap-6 sm:flex-row">
                <!-- Foto -->
                <div class="flex flex-col items-center gap-3 sm:w-40">
                    <div class="flex h-32 w-32 items-center justify-center overflow-hidden rounded-2xl bg-indigo-100 text-3xl font-bold text-indigo-600">
                        <img v-if="fotoPreview" :src="fotoPreview" alt="Foto siswa" class="h-full w-full object-cover" />
                        <span v-else>{{ initials }}</span>
                    </div>
                    <label class="cursor-pointer rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        {{ fotoPreview ? 'Ganti foto' : 'Pilih foto' }}
                        <input type="file" accept="image/png,image/jpeg" class="hidden" @change="pilihFoto" />
                    </label>
                    <button v-if="fotoPreview" type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="hapusFoto">Hapus foto</button>
                    <p class="text-center text-[11px] text-slate-400">JPG atau PNG, maks 2 MB</p>
                    <p v-if="form.errors.foto" class="text-center text-xs text-rose-600">{{ form.errors.foto }}</p>
                </div>

                <!-- Isian -->
                <div class="grid flex-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label :class="label">Nama lengkap <span class="text-rose-500">*</span></label>
                        <input v-model="form.nama" type="text" placeholder="Contoh: Andi Pratama" :class="input(form.errors.nama)" />
                        <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-600">{{ form.errors.nama }}</p>
                    </div>

                    <div>
                        <label :class="label">NIS <span class="text-rose-500">*</span></label>
                        <input v-model="form.nis" type="text" placeholder="Contoh: 2024001" :class="input(form.errors.nis)" />
                        <p v-if="form.errors.nis" class="mt-1 text-xs text-rose-600">{{ form.errors.nis }}</p>
                        <p v-else class="mt-1 text-[11px] text-slate-400">NIS juga menjadi username untuk login</p>
                    </div>

                    <div>
                        <label :class="label">Jenis kelamin <span class="text-rose-500">*</span></label>
                        <div class="flex gap-2">
                            <label
                                v-for="o in [{ v: 'L', t: 'Laki-laki' }, { v: 'P', t: 'Perempuan' }]"
                                :key="o.v"
                                class="flex flex-1 cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-sm font-medium transition"
                                :class="form.jenis_kelamin === o.v
                                    ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                    : form.errors.jenis_kelamin ? 'border-rose-300 text-slate-500' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                            >
                                <input v-model="form.jenis_kelamin" type="radio" :value="o.v" class="hidden" />
                                {{ o.t }}
                            </label>
                        </div>
                        <p v-if="form.errors.jenis_kelamin" class="mt-1 text-xs text-rose-600">{{ form.errors.jenis_kelamin }}</p>
                    </div>

                    <div>
                        <label :class="label">Tempat lahir</label>
                        <input v-model="form.tempat_lahir" type="text" placeholder="Contoh: Bekasi" :class="input(form.errors.tempat_lahir)" />
                        <p v-if="form.errors.tempat_lahir" class="mt-1 text-xs text-rose-600">{{ form.errors.tempat_lahir }}</p>
                    </div>

                    <div>
                        <label :class="label">Tanggal lahir</label>
                        <input v-model="form.tanggal_lahir" type="date" :class="input(form.errors.tanggal_lahir)" />
                        <p v-if="form.errors.tanggal_lahir" class="mt-1 text-xs text-rose-600">{{ form.errors.tanggal_lahir }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <label :class="label">Kelas <span class="text-rose-500">*</span></label>
                        <select v-model="form.kelas_id" :class="input(form.errors.kelas_id)">
                            <option value="">Pilih kelas</option>
                            <option v-for="k in kelas" :key="k.id" :value="k.id">{{ k.nama }}</option>
                        </select>
                        <p v-if="form.errors.kelas_id" class="mt-1 text-xs text-rose-600">{{ form.errors.kelas_id }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Wali -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="font-bold text-slate-800">Orang Tua / Wali</h2>
            <p class="mt-0.5 text-xs text-slate-400">Opsional, untuk keperluan administrasi</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label :class="label">Nama orang tua / wali</label>
                    <input v-model="form.nama_wali" type="text" :class="input(form.errors.nama_wali)" />
                    <p v-if="form.errors.nama_wali" class="mt-1 text-xs text-rose-600">{{ form.errors.nama_wali }}</p>
                </div>
                <div>
                    <label :class="label">No. HP</label>
                    <input v-model="form.hp_wali" type="tel" placeholder="08xxxxxxxxxx" :class="input(form.errors.hp_wali)" />
                    <p v-if="form.errors.hp_wali" class="mt-1 text-xs text-rose-600">{{ form.errors.hp_wali }}</p>
                </div>
                <div class="sm:col-span-2">
                    <label :class="label">Alamat</label>
                    <textarea v-model="form.alamat" rows="3" :class="input(form.errors.alamat)"></textarea>
                    <p v-if="form.errors.alamat" class="mt-1 text-xs text-rose-600">{{ form.errors.alamat }}</p>
                </div>
            </div>
        </section>

        <!-- Akun -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="font-bold text-slate-800">Akun Login</h2>
            <p class="mt-0.5 text-xs text-slate-400">Siswa masuk memakai NIS dan password. Siswa diminta mengganti password saat login pertama.</p>

            <div class="mt-5 space-y-4">
                <label v-if="!editing" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                    <input v-model="pakaiNis" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                    <div>
                        <div class="text-sm font-medium text-slate-700">Password awal sama dengan NIS</div>
                        <div class="text-xs text-slate-400">Hilangkan centang untuk menentukan password sendiri</div>
                    </div>
                </label>

                <label v-else class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                    <input v-model="ubahPass" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                    <div>
                        <div class="text-sm font-medium text-slate-700">Atur ulang password</div>
                        <div class="text-xs text-slate-400">Biarkan tidak dicentang jika password tidak diubah</div>
                    </div>
                </label>

                <div v-if="tampilPass">
                    <label :class="label">{{ editing ? 'Password baru' : 'Password' }}</label>
                    <div class="relative">
                        <input
                            v-model="form.password"
                            :type="lihatPass ? 'text' : 'password'"
                            placeholder="Minimal 8 karakter"
                            :class="input(form.errors.password)"
                            class="pr-16"
                        />
                        <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-indigo-600" @click="lihatPass = !lihatPass">
                            {{ lihatPass ? 'Sembunyi' : 'Lihat' }}
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                </div>

                <label v-if="editing" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                    <input v-model="form.aktif" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                    <div>
                        <div class="text-sm font-medium text-slate-700">Siswa aktif</div>
                        <div class="text-xs text-slate-400">Hilangkan centang untuk siswa yang lulus atau pindah. Riwayatnya tetap tersimpan.</div>
                    </div>
                </label>
            </div>
        </section>

        <!-- Tombol -->
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Link
                :href="route('admin.siswa.index')"
                class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
            >Batal</Link>
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
            >{{ editing ? 'Simpan Perubahan' : 'Simpan Siswa' }}</button>
        </div>
    </form>
</template>
