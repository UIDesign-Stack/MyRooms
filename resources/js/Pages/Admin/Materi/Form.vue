<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    materi: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const editing = props.materi !== null;

const jenis = [
    { k: 'file', t: 'Upload File', d: 'PDF atau Word', icon: '▣' },
    { k: 'link', t: 'Link', d: 'YouTube, Drive, dan lainnya', icon: '↗' },
    { k: 'teks', t: 'Tulis di Web', d: 'Ketik materi langsung', icon: '✎' },
];

const semesterId = ref(editing ? props.materi.semester_id : props.semesterDefault || '');

const form = useForm({
    judul: props.materi?.judul ?? '',
    mapel_id: props.materi?.mapel_id ?? '',
    kelas_ids: props.materi?.kelas_ids ?? [],
    deskripsi: props.materi?.deskripsi ?? '',
    jenis: props.materi?.jenis ?? 'file',
    file: null,
    url: props.materi?.url ?? '',
    isi: props.materi?.isi ?? '',
    diterbitkan: props.materi?.diterbitkan ?? true,
});

const mapelOpsi = computed(() => props.mapelList.filter((m) => m.semester_id === semesterId.value));
const kelasOpsi = computed(() => props.mapelList.find((m) => m.id === form.mapel_id)?.kelas ?? []);

// Ganti semester: mapel yang tidak ada di semester itu dilepas
watch(semesterId, () => {
    if (!mapelOpsi.value.some((m) => m.id === form.mapel_id)) form.mapel_id = '';
});
// Ganti mapel: kelas yang tidak diajar pada mapel baru dilepas
watch(
    () => form.mapel_id,
    () => {
        form.kelas_ids = form.kelas_ids.filter((id) => kelasOpsi.value.some((k) => k.id === id));
    }
);

function toggleKelas(id) {
    const i = form.kelas_ids.indexOf(id);
    i === -1 ? form.kelas_ids.push(id) : form.kelas_ids.splice(i, 1);
}

function pilihSemua() {
    form.kelas_ids = form.kelas_ids.length === kelasOpsi.value.length ? [] : kelasOpsi.value.map((k) => k.id);
}

function pilihFile(ev) {
    form.file = ev.target.files[0] ?? null;
}

const ukuran = (b) => (!b ? '' : b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.ceil(b / 1024) + ' KB');

function simpan() {
    form.transform((d) => ({
        ...d,
        diterbitkan: d.diterbitkan ? 1 : 0,
        ...(editing ? { _method: 'put' } : {}),
    }));

    const opsi = { forceFormData: true, preserveScroll: true };
    editing
        ? form.post(route('admin.materi.update', props.materi.id), opsi)
        : form.post(route('admin.materi.store'), opsi);
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head :title="editing ? 'Ubah Materi' : 'Tambah Materi'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Materi' : 'Tambah Materi' }}</template>

        <div class="mx-auto max-w-3xl space-y-5">

            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.materi.index')" class="hover:text-indigo-600">Materi</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? `Ubah: ${materi.judul}` : 'Tambah Materi' }}</span>
            </div>

            <form class="space-y-5" @submit.prevent="simpan">

                <!-- Informasi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Informasi Materi</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Tanda <span class="text-rose-500">*</span> wajib diisi</p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label :class="label">Judul materi <span class="text-rose-500">*</span></label>
                            <input v-model="form.judul" type="text" maxlength="200" placeholder="Contoh: Bab 3: Fotosintesis" :class="input(form.errors.judul)" />
                            <p v-if="form.errors.judul" class="mt-1 text-xs text-rose-600">{{ form.errors.judul }}</p>
                        </div>

                        <div>
                            <label :class="label">Semester</label>
                            <select v-model="semesterId" :class="input()">
                                <option v-for="s in semesterList" :key="s.id" :value="s.id">
                                    {{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label :class="label">Mata pelajaran <span class="text-rose-500">*</span></label>
                            <select v-model="form.mapel_id" :class="input(form.errors.mapel_id)">
                                <option value="">Pilih mapel</option>
                                <option v-for="m in mapelOpsi" :key="m.id" :value="m.id">{{ m.nama }}</option>
                            </select>
                            <p v-if="form.errors.mapel_id" class="mt-1 text-xs text-rose-600">{{ form.errors.mapel_id }}</p>
                            <p v-else-if="!mapelOpsi.length" class="mt-1 text-[11px] text-amber-600">Belum ada mapel aktif di semester ini.</p>
                        </div>

                        <div class="sm:col-span-2">
                            <div class="flex items-center justify-between">
                                <label :class="label">Untuk kelas <span class="text-rose-500">*</span></label>
                                <button v-if="kelasOpsi.length" type="button" class="mb-1.5 text-xs font-semibold text-indigo-600 hover:underline" @click="pilihSemua">
                                    {{ form.kelas_ids.length === kelasOpsi.length ? 'Batal pilih semua' : 'Pilih semua' }}
                                </button>
                            </div>
                            <div v-if="kelasOpsi.length" class="flex flex-wrap gap-2">
                                <button
                                    v-for="k in kelasOpsi"
                                    :key="k.id"
                                    type="button"
                                    class="rounded-xl border px-4 py-2 text-sm font-semibold transition"
                                    :class="form.kelas_ids.includes(k.id)
                                        ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                        : form.errors.kelas_ids ? 'border-rose-300 text-slate-500' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                                    @click="toggleKelas(k.id)"
                                >{{ k.nama }}</button>
                            </div>
                            <p v-else class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500">Pilih mata pelajaran dulu untuk melihat kelas yang diajar.</p>
                            <p v-if="form.errors.kelas_ids" class="mt-1 text-xs text-rose-600">{{ form.errors.kelas_ids }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label :class="label">Deskripsi singkat</label>
                            <textarea v-model="form.deskripsi" rows="2" maxlength="1000" placeholder="Opsional" :class="input(form.errors.deskripsi)"></textarea>
                            <p v-if="form.errors.deskripsi" class="mt-1 text-xs text-rose-600">{{ form.errors.deskripsi }}</p>
                        </div>
                    </div>
                </section>

                <!-- Isi materi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Isi Materi</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Pilih bentuk materi</p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        <button
                            v-for="j in jenis"
                            :key="j.k"
                            type="button"
                            class="rounded-xl border p-4 text-left transition"
                            :class="form.jenis === j.k ? 'border-indigo-500 bg-indigo-50' : 'border-slate-200 hover:bg-slate-50'"
                            @click="form.jenis = j.k"
                        >
                            <div class="text-2xl" :class="form.jenis === j.k ? 'text-indigo-600' : 'text-slate-400'">{{ j.icon }}</div>
                            <div class="mt-2 text-sm font-bold" :class="form.jenis === j.k ? 'text-indigo-700' : 'text-slate-700'">{{ j.t }}</div>
                            <div class="text-xs text-slate-400">{{ j.d }}</div>
                        </button>
                    </div>

                    <!-- Upload file -->
                    <div v-if="form.jenis === 'file'" class="mt-5">
                        <div v-if="editing && materi.jenis === 'file' && materi.file_nama && !form.file" class="mb-3 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-xl text-rose-600">▣</div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-semibold text-slate-700">{{ materi.file_nama }}</div>
                                <div class="text-xs text-slate-400">File saat ini · {{ ukuran(materi.file_ukuran) }}</div>
                            </div>
                        </div>

                        <div v-if="!form.file">
                            <label
                                class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-8 text-center transition hover:bg-slate-50"
                                :class="form.errors.file ? 'border-rose-300' : 'border-slate-300'"
                            >
                                <div class="text-3xl text-slate-300">▣</div>
                                <p class="mt-2 text-sm font-semibold text-slate-600">
                                    {{ editing && materi.file_nama ? 'Klik untuk mengganti file' : 'Klik untuk memilih file' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">PDF, DOC, atau DOCX, maksimal 10 MB</p>
                                <input type="file" accept=".pdf,.doc,.docx" class="hidden" @change="pilihFile" />
                            </label>
                        </div>

                        <div v-else class="flex items-center gap-3 rounded-xl border border-indigo-200 bg-indigo-50 p-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-xl text-indigo-600">▣</div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-semibold text-slate-700">{{ form.file.name }}</div>
                                <div class="text-xs text-slate-400">{{ ukuran(form.file.size) }} · file baru</div>
                            </div>
                            <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="form.file = null">Batal</button>
                        </div>

                        <p v-if="form.errors.file" class="mt-1 text-xs text-rose-600">{{ form.errors.file }}</p>
                        <p class="mt-2 text-[11px] text-slate-400">File Word dikonversi ke PDF di server supaya tampil rapi di HP siswa.</p>
                    </div>

                    <!-- Link -->
                    <div v-if="form.jenis === 'link'" class="mt-5">
                        <label :class="label">Alamat link <span class="text-rose-500">*</span></label>
                        <input v-model="form.url" type="url" placeholder="https://..." :class="input(form.errors.url)" />
                        <p v-if="form.errors.url" class="mt-1 text-xs text-rose-600">{{ form.errors.url }}</p>
                        <p v-else class="mt-1 text-[11px] text-slate-400">Siswa hanya akan melihat tautan ini dan membukanya di browser.</p>
                    </div>

                    <!-- Teks -->
                    <div v-if="form.jenis === 'teks'" class="mt-5">
                        <label :class="label">Isi materi <span class="text-rose-500">*</span></label>
                        <textarea v-model="form.isi" rows="12" placeholder="Tulis materi di sini..." :class="input(form.errors.isi)"></textarea>
                        <p v-if="form.errors.isi" class="mt-1 text-xs text-rose-600">{{ form.errors.isi }}</p>
                    </div>
                </section>

                <!-- Publikasi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-bold text-slate-800">Terbitkan</h2>
                            <p class="mt-0.5 text-xs text-slate-400">Materi draft hanya terlihat oleh guru, belum muncul di siswa</p>
                        </div>
                        <button
                            type="button"
                            class="relative h-7 w-12 shrink-0 rounded-full transition"
                            :class="form.diterbitkan ? 'bg-emerald-500' : 'bg-slate-300'"
                            @click="form.diterbitkan = !form.diterbitkan"
                        >
                            <span class="absolute top-0.5 h-6 w-6 rounded-full bg-white shadow transition-all" :class="form.diterbitkan ? 'left-[22px]' : 'left-0.5'"></span>
                        </button>
                    </div>
                    <span
                        class="mt-3 inline-block rounded-full px-3 py-1 text-xs font-semibold"
                        :class="form.diterbitkan ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                    >{{ form.diterbitkan ? 'Langsung terbit' : 'Simpan sebagai draft' }}</span>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link
                        :href="route('admin.materi.index')"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50"
                    >Batal</Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60"
                    >{{ form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Materi' }}</button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>
