<script setup>
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    tugas: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const editing = props.tugas !== null;
const terkunci = editing && props.tugas.terkunci;

const semesterId = ref(editing ? props.tugas.semester_id : props.semesterDefault || '');

const form = useForm({
    judul: props.tugas?.judul ?? '',
    mapel_id: props.tugas?.mapel_id ?? '',
    kelas_ids: props.tugas?.kelas_ids ?? [],
    instruksi: props.tugas?.instruksi ?? '',
    lampiran: null,
    hapus_lampiran: false,
    tanggal: props.tugas?.tanggal ?? '',
    jam: props.tugas?.jam ?? '23:59',
    nilai_maks: props.tugas?.nilai_maks ?? 100,
    kumpul_file: props.tugas?.kumpul_file ?? true,
    kumpul_teks: props.tugas?.kumpul_teks ?? false,
    izinkan_terlambat: props.tugas?.izinkan_terlambat ?? false,
    diterbitkan: props.tugas?.diterbitkan ?? true,
});

const mapelOpsi = computed(() => props.mapelList.filter((m) => m.semester_id === semesterId.value));
const kelasOpsi = computed(() => props.mapelList.find((m) => m.id === form.mapel_id)?.kelas ?? []);

watch(semesterId, () => {
    if (!mapelOpsi.value.some((m) => m.id === form.mapel_id)) form.mapel_id = '';
});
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

function pilihLampiran(ev) {
    form.lampiran = ev.target.files[0] ?? null;
    if (form.lampiran) form.hapus_lampiran = false;
}

const lampiranLama = computed(
    () => editing && props.tugas.lampiran_nama && !form.hapus_lampiran && !form.lampiran
);

function simpan() {
    form.transform((d) => {
        const dasar = {
            ...d,
            kumpul_file: d.kumpul_file ? 1 : 0,
            kumpul_teks: d.kumpul_teks ? 1 : 0,
            izinkan_terlambat: d.izinkan_terlambat ? 1 : 0,
            diterbitkan: d.diterbitkan ? 1 : 0,
            hapus_lampiran: d.hapus_lampiran ? 1 : 0,
            ...(editing ? { _method: 'put' } : {}),
        };
        if (terkunci) {
            delete dasar.mapel_id;
            delete dasar.kelas_ids;
        }
        return dasar;
    });

    const opsi = { forceFormData: true, preserveScroll: true };
    editing
        ? form.post(route('admin.tugas.update', props.tugas.id), opsi)
        : form.post(route('admin.tugas.store'), opsi);
}

const input = (err) =>
    'w-full rounded-xl border px-3 py-2.5 text-sm focus:outline-none focus:ring-2 disabled:bg-slate-50 disabled:text-slate-500 ' +
    (err
        ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-100'
        : 'border-slate-200 focus:border-indigo-400 focus:ring-indigo-100');
const label = 'mb-1.5 block text-xs font-semibold text-slate-500';
</script>

<template>
    <Head :title="editing ? 'Ubah Tugas' : 'Tambah Tugas'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Tugas' : 'Tambah Tugas' }}</template>

        <div class="mx-auto max-w-3xl space-y-5">

            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.tugas.index')" class="hover:text-indigo-600">Tugas</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? `Ubah: ${tugas.judul}` : 'Tambah Tugas' }}</span>
            </div>

            <p v-if="terkunci" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Tugas ini sudah dikumpulkan siswa, jadi mapel dan kelas dikunci. Judul, instruksi, batas waktu, dan pengaturan lain masih bisa diubah.
            </p>

            <form class="space-y-5" @submit.prevent="simpan">

                <!-- Informasi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Informasi Tugas</h2>
                    <p class="mt-0.5 text-xs text-slate-400">Tanda <span class="text-rose-500">*</span> wajib diisi. Judul ini juga menjadi judul di kolom nilai.</p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label :class="label">Judul tugas <span class="text-rose-500">*</span></label>
                            <input v-model="form.judul" type="text" maxlength="200" placeholder="Contoh: Tugas Bab 3: Fotosintesis" :class="input(form.errors.judul)" />
                            <p v-if="form.errors.judul" class="mt-1 text-xs text-rose-600">{{ form.errors.judul }}</p>
                        </div>

                        <div>
                            <label :class="label">Semester</label>
                            <select v-model="semesterId" :disabled="terkunci" :class="input()">
                                <option v-for="s in semesterList" :key="s.id" :value="s.id">{{ s.label }}{{ s.aktif ? ' (aktif)' : '' }}</option>
                            </select>
                        </div>

                        <div>
                            <label :class="label">Mata pelajaran <span class="text-rose-500">*</span></label>
                            <select v-model="form.mapel_id" :disabled="terkunci" :class="input(form.errors.mapel_id)">
                                <option value="">Pilih mapel</option>
                                <option v-for="m in mapelOpsi" :key="m.id" :value="m.id">{{ m.nama }}</option>
                            </select>
                            <p v-if="form.errors.mapel_id" class="mt-1 text-xs text-rose-600">{{ form.errors.mapel_id }}</p>
                            <p v-else-if="!mapelOpsi.length" class="mt-1 text-[11px] text-amber-600">Belum ada mapel aktif di semester ini.</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label :class="label">Untuk kelas <span class="text-rose-500">*</span></label>
                            <div v-if="kelasOpsi.length" class="flex flex-wrap gap-2">
                                <button
                                    v-for="k in kelasOpsi"
                                    :key="k.id"
                                    type="button"
                                    :disabled="terkunci"
                                    class="rounded-xl border px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed"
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
                            <label :class="label">Instruksi tugas</label>
                            <textarea v-model="form.instruksi" rows="5" placeholder="Jelaskan apa yang harus dikerjakan siswa..." :class="input(form.errors.instruksi)"></textarea>
                            <p v-if="form.errors.instruksi" class="mt-1 text-xs text-rose-600">{{ form.errors.instruksi }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label :class="label">Lampiran (opsional)</label>

                            <div v-if="lampiranLama" class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <span class="text-xl text-slate-400">▣</span>
                                <span class="min-w-0 flex-1 truncate text-sm text-slate-600">{{ tugas.lampiran_nama }} <span class="text-xs text-slate-400">(lampiran saat ini)</span></span>
                                <button type="button" class="text-xs font-semibold text-rose-600 hover:underline" @click="form.hapus_lampiran = true">Hapus</button>
                            </div>
                            <p v-if="editing && form.hapus_lampiran" class="mb-2 rounded-xl bg-amber-50 p-3 text-xs text-amber-700">
                                Lampiran akan dihapus saat disimpan.
                                <button type="button" class="font-semibold underline" @click="form.hapus_lampiran = false">Batalkan</button>
                            </p>

                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed px-4 py-3 hover:bg-slate-50" :class="form.errors.lampiran ? 'border-rose-300' : 'border-slate-300'">
                                <span class="text-xl text-slate-400">▣</span>
                                <span class="min-w-0 flex-1 truncate text-sm text-slate-500">
                                    {{ form.lampiran?.name || 'Klik untuk melampirkan file (PDF, Word, atau gambar, maks 10 MB)' }}
                                </span>
                                <input type="file" class="hidden" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" @change="pilihLampiran" />
                            </label>
                            <p v-if="form.errors.lampiran" class="mt-1 text-xs text-rose-600">{{ form.errors.lampiran }}</p>
                        </div>
                    </div>
                </section>

                <!-- Pengaturan -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="font-bold text-slate-800">Pengaturan Pengumpulan</h2>

                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label :class="label">Batas tanggal <span class="text-rose-500">*</span></label>
                            <input v-model="form.tanggal" type="date" :class="input(form.errors.tanggal)" />
                            <p v-if="form.errors.tanggal" class="mt-1 text-xs text-rose-600">{{ form.errors.tanggal }}</p>
                        </div>
                        <div>
                            <label :class="label">Batas jam <span class="text-rose-500">*</span></label>
                            <input v-model="form.jam" type="time" :class="input(form.errors.jam)" />
                            <p v-if="form.errors.jam" class="mt-1 text-xs text-rose-600">{{ form.errors.jam }}</p>
                        </div>
                        <div>
                            <label :class="label">Nilai maksimal <span class="text-rose-500">*</span></label>
                            <input v-model.number="form.nilai_maks" type="number" min="1" max="1000" :class="input(form.errors.nilai_maks)" />
                            <p v-if="form.errors.nilai_maks" class="mt-1 text-xs text-rose-600">{{ form.errors.nilai_maks }}</p>
                        </div>
                    </div>

                    <div class="mt-5">
                        <label :class="label">Cara siswa mengumpulkan <span class="text-rose-500">*</span></label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 hover:bg-slate-50" :class="form.kumpul_file ? 'border-indigo-500 bg-indigo-50' : 'border-slate-200'">
                                <input v-model="form.kumpul_file" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                                <div>
                                    <div class="text-sm font-semibold text-slate-700">Upload file</div>
                                    <div class="text-xs text-slate-400">PDF, Word, atau foto</div>
                                </div>
                            </label>
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 hover:bg-slate-50" :class="form.kumpul_teks ? 'border-indigo-500 bg-indigo-50' : 'border-slate-200'">
                                <input v-model="form.kumpul_teks" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                                <div>
                                    <div class="text-sm font-semibold text-slate-700">Jawaban teks</div>
                                    <div class="text-xs text-slate-400">Diketik langsung di aplikasi</div>
                                </div>
                            </label>
                        </div>
                        <p v-if="form.errors.kumpul_file" class="mt-1 text-xs text-rose-600">{{ form.errors.kumpul_file }}</p>
                    </div>

                    <label class="mt-5 flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50">
                        <input v-model="form.izinkan_terlambat" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600" />
                        <div>
                            <div class="text-sm font-medium text-slate-700">Izinkan pengumpulan terlambat</div>
                            <div class="text-xs text-slate-400">Pengumpulan setelah batas waktu tetap diterima dan ditandai terlambat</div>
                        </div>
                    </label>
                </section>

                <!-- Publikasi -->
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-bold text-slate-800">Terbitkan</h2>
                            <p class="mt-0.5 text-xs text-slate-400">Tugas draft belum muncul di siswa</p>
                        </div>
                        <button type="button" class="relative h-7 w-12 shrink-0 rounded-full transition" :class="form.diterbitkan ? 'bg-emerald-500' : 'bg-slate-300'" @click="form.diterbitkan = !form.diterbitkan">
                            <span class="absolute top-0.5 h-6 w-6 rounded-full bg-white shadow transition-all" :class="form.diterbitkan ? 'left-[22px]' : 'left-0.5'"></span>
                        </button>
                    </div>
                    <span class="mt-3 inline-block rounded-full px-3 py-1 text-xs font-semibold" :class="form.diterbitkan ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                        {{ form.diterbitkan ? 'Langsung terbit' : 'Simpan sebagai draft' }}
                    </span>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.tugas.index')" class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</Link>
                    <button type="submit" :disabled="form.processing" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700 disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Tugas' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>
