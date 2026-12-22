<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    mapel: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    kelasList: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const editing = props.mapel !== null;

const form = useForm({
    semester_id: props.semesterDefault || '',
    kode: props.mapel?.kode ?? '',
    nama: props.mapel?.nama ?? '',
    jam_per_minggu: props.mapel?.jam_per_minggu ?? '',
    deskripsi: props.mapel?.deskripsi ?? '',
    kelas_ids: props.mapel?.kelas_ids ?? [],
    aktif: props.mapel?.aktif ?? true,
});

function toggleKelas(id) {
    const i = form.kelas_ids.indexOf(id);
    i === -1 ? form.kelas_ids.push(id) : form.kelas_ids.splice(i, 1);
}

function pilihSemua() {
    form.kelas_ids = form.kelas_ids.length === props.kelasList.length ? [] : props.kelasList.map((k) => k.id);
}

function simpan() {
    form.transform((d) => ({ ...d, aktif: d.aktif ? 1 : 0 }));
    editing
        ? form.put(route('admin.mapel.update', props.mapel.id))
        : form.post(route('admin.mapel.store'));
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head :title="editing ? 'Ubah Mapel' : 'Tambah Mapel'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran' }}</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.mapel.index')" class="hover:text-indigo-600">Mata Pelajaran</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? `Ubah: ${mapel.nama}` : 'Tambah Mapel' }}</span>
            </div>

            <form class="space-y-5" @submit.prevent="simpan">

                <!-- Informasi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Informasi Mata Pelajaran</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label :class="label">Nama mapel <span class="text-rose-500">*</span></label>
                            <input v-model="form.nama" type="text" placeholder="Contoh: Biologi" :class="input(form.errors.nama)" />
                            <p v-if="form.errors.nama" class="mt-1 text-xs text-rose-600">{{ form.errors.nama }}</p>
                        </div>

                        <div>
                            <label :class="label">Kode <span class="text-rose-500">*</span></label>
                            <input
                                v-model="form.kode"
                                type="text"
                                maxlength="5"
                                placeholder="BIO"
                                :class="input(form.errors.kode)"
                                class="uppercase"
                            />
                            <p v-if="form.errors.kode" class="mt-1 text-xs text-rose-600">{{ form.errors.kode }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label :class="label">Semester <span class="text-rose-500">*</span></label>
                            <input
                                v-if="editing"
                                type="text"
                                :value="mapel.semester_label"
                                disabled
                                :class="input()"
                                class="cursor-not-allowed bg-slate-50 text-slate-500"
                            />
                            <select v-else v-model="form.semester_id" :class="input(form.errors.semester_id)">
                                <option value="">Pilih semester</option>
                                <option v-for="s in semesterList" :key="s.id" :value="s.id">
                                    {{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}
                                </option>
                            </select>
                            <p v-if="form.errors.semester_id" class="mt-1 text-xs text-rose-600">{{ form.errors.semester_id }}</p>
                            <p v-else-if="editing" class="mt-1 text-[11px] text-slate-400">Semester tidak bisa diubah. Untuk semester lain, buat mapel baru di semester itu.</p>
                        </div>

                        <div>
                            <label :class="label">Jam per minggu</label>
                            <input v-model="form.jam_per_minggu" type="number" min="1" max="20" placeholder="Contoh: 4" :class="input(form.errors.jam_per_minggu)" />
                            <p v-if="form.errors.jam_per_minggu" class="mt-1 text-xs text-rose-600">{{ form.errors.jam_per_minggu }}</p>
                        </div>

                        <div class="sm:col-span-3">
                            <label :class="label">Deskripsi</label>
                            <textarea
                                v-model="form.deskripsi"
                                rows="3"
                                placeholder="Catatan singkat tentang mapel ini (opsional)"
                                :class="input(form.errors.deskripsi)"
                            ></textarea>
                            <p v-if="form.errors.deskripsi" class="mt-1 text-xs text-rose-600">{{ form.errors.deskripsi }}</p>
                        </div>
                    </div>
                </section>

                <!-- Kelas -->
                <section class="rounded-2xl border bg-white p-5 shadow-sm sm:p-6" :class="form.errors.kelas_ids ? 'border-rose-300' : 'border-slate-200'">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-slate-800">Kelas yang Diajar <span class="text-rose-500">*</span></h2>
                            <p class="mt-0.5 text-xs text-slate-400">Pilih satu atau lebih kelas untuk mapel ini</p>
                        </div>
                        <button v-if="kelasList.length" type="button" class="shrink-0 text-xs font-semibold text-indigo-600 hover:underline" @click="pilihSemua">
                            {{ form.kelas_ids.length === kelasList.length ? 'Batal pilih semua' : 'Pilih semua' }}
                        </button>
                    </div>

                    <div v-if="kelasList.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <button
                            v-for="k in kelasList"
                            :key="k.id"
                            type="button"
                            class="flex items-center justify-between rounded-xl border px-4 py-3 text-sm font-semibold transition"
                            :class="form.kelas_ids.includes(k.id)
                                ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                            @click="toggleKelas(k.id)"
                        >
                            {{ k.nama }}
                            <span v-if="form.kelas_ids.includes(k.id)">✓</span>
                        </button>
                    </div>
                    <p v-else class="mt-4 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">
                        Belum ada kelas. Tambahkan dulu di menu
                        <Link :href="route('admin.kelas.index')" class="font-semibold underline">Kelas</Link>.
                    </p>

                    <p v-if="form.errors.kelas_ids" class="mt-3 text-xs text-rose-600">{{ form.errors.kelas_ids }}</p>
                    <p v-else class="mt-3 text-xs text-slate-400">{{ form.kelas_ids.length }} kelas dipilih</p>
                </section>

                <!-- Status -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-bold text-slate-800">Status</h2>
                            <p class="mt-0.5 text-xs text-slate-400">
                                Mapel nonaktif tidak tampil di absensi, materi, dan ujian, tapi datanya tetap tersimpan
                            </p>
                        </div>
                        <button
                            type="button"
                            class="relative h-7 w-12 shrink-0 rounded-full transition"
                            :class="form.aktif ? 'bg-emerald-500' : 'bg-slate-300'"
                            @click="form.aktif = !form.aktif"
                        >
                            <span
                                class="absolute top-0.5 h-6 w-6 rounded-full bg-white shadow transition-all"
                                :class="form.aktif ? 'left-[22px]' : 'left-0.5'"
                            ></span>
                        </button>
                    </div>
                    <span
                        class="mt-3 inline-block rounded-full px-3 py-1 text-xs font-semibold"
                        :class="form.aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                    >{{ form.aktif ? 'Aktif' : 'Nonaktif' }}</span>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link
                        :href="route('admin.mapel.index')"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
                    >Batal</Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                    >{{ editing ? 'Simpan Perubahan' : 'Simpan Mapel' }}</button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>
