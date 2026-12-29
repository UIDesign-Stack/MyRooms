<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';

const props = defineProps({
    siswa: Object,
    kelas: Array,
    filters: { type: Object, default: () => ({}) },
    ringkas: Object,
});

const search = ref(props.filters.search ?? '');
const kelasId = ref(props.filters.kelas_id ?? '');
const status = ref(props.filters.status ?? '');

function cari() {
    router.get(
        route('admin.siswa.index'),
        {
            search: search.value || undefined,
            kelas_id: kelasId.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

let timer;
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(cari, 350);
});
watch([kelasId, status], cari);

const mengimpor = ref(false);
const galatImpor = ref('');
function impor(e) {
    const file = e.target.files[0];
    if (!file) return;
    galatImpor.value = '';
    router.post(route('admin.siswa.impor'), { file }, {
        forceFormData: true,
        preserveScroll: true,
        onStart: () => (mengimpor.value = true),
        onError: (err) => (galatImpor.value = err.file),
        onFinish: () => {
            mengimpor.value = false;
            e.target.value = '';
        },
    });
}

const undang = (s) => router.post(route('admin.siswa.undang', s.id));

function ubahStatus(s) {
    router.patch(route('admin.siswa.status', s.id), {}, { preserveScroll: true });
}

function hapus(s) {
    if (confirm(`Hapus siswa ${s.nama}? Akun login juga ikut terhapus. Untuk siswa yang lulus atau pindah, sebaiknya dinonaktifkan saja.`)) {
        router.delete(route('admin.siswa.destroy', s.id), { preserveScroll: true });
    }
}

const initials = (n) => n.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase();

const labelHalaman = (l) =>
    l.includes('Previous') ? '‹' : l.includes('Next') ? '›' : l;

const input =
    'w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100';
const kartu = 'rounded-2xl border border-slate-200 bg-white p-4 shadow-sm';
</script>

<template>
    <Head title="Data Siswa" />

    <GuruLayout>
        <template #title>Data Siswa</template>

        <div class="space-y-5">
            <!-- Ringkasan -->
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div :class="kartu">
                    <div class="text-2xl font-extrabold text-slate-800">{{ ringkas.total }}</div>
                    <div class="text-xs text-slate-500">Total siswa</div>
                </div>
                <div :class="kartu">
                    <div class="text-2xl font-extrabold text-indigo-600">{{ ringkas.laki }}</div>
                    <div class="text-xs text-slate-500">Laki-laki</div>
                </div>
                <div :class="kartu">
                    <div class="text-2xl font-extrabold text-violet-600">{{ ringkas.perempuan }}</div>
                    <div class="text-xs text-slate-500">Perempuan</div>
                </div>
                <div :class="kartu">
                    <div class="text-2xl font-extrabold text-amber-600">{{ ringkas.kelas }}</div>
                    <div class="text-xs text-slate-500">Kelas</div>
                </div>
            </div>

            <!-- Tabel -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                    <input v-model="search" type="text" placeholder="Cari nama atau NIS..." :class="input" class="lg:max-w-xs" />
                    <select v-model="kelasId" :class="input" class="lg:max-w-[170px]">
                        <option value="">Semua kelas</option>
                        <option v-for="k in kelas" :key="k.id" :value="k.id">{{ k.nama }}</option>
                    </select>
                    <select v-model="status" :class="input" class="lg:max-w-[160px]">
                        <option value="">Semua status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                    <div class="flex gap-2 lg:ml-auto">
                        <a :href="route('admin.siswa.templat')" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Unduh templat</a>
                        <label class="cursor-pointer rounded-xl border border-emerald-600 px-4 py-2.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">
                            {{ mengimpor ? 'Mengimpor...' : 'Impor Excel' }}
                            <input type="file" accept=".xlsx,.xls" class="sr-only" :disabled="mengimpor" @change="impor" />
                        </label>
                        <Link :href="route('admin.siswa.create')" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-700">+ Tambah Siswa</Link>
                    </div>
                </div>

                <p v-if="galatImpor" role="alert" class="mt-4 whitespace-pre-line rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">{{ galatImpor }}</p>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs uppercase tracking-wide text-slate-400">
                                <th class="px-3 py-3">Siswa</th>
                                <th class="px-3 py-3">NIS</th>
                                <th class="px-3 py-3">Kelas</th>
                                <th class="px-3 py-3">L/P</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="s in siswa.data" :key="s.id" class="border-b border-slate-100 hover:bg-slate-50" :class="!s.aktif && 'text-slate-400'">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <img v-if="s.foto_url" :src="s.foto_url" alt="" class="h-9 w-9 rounded-xl object-cover" />
                                        <div v-else class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-100 text-xs font-bold text-indigo-700">
                                            {{ initials(s.nama) }}
                                        </div>
                                        <div>
                                            <span class="font-medium" :class="s.aktif && 'text-slate-800'">{{ s.nama }}</span>
                                            <span v-if="!s.punya_akun" class="block text-[11px] text-amber-600">Belum punya akun</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 font-mono">{{ s.nis }}</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ s.kelas }}</span>
                                </td>
                                <td class="px-3 py-3">{{ s.jenis_kelamin }}</td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="s.aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">{{ s.aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right">
                                    <Link :href="route('admin.siswa.edit', s.id)" class="mr-3 text-xs font-semibold text-indigo-600 hover:underline">Ubah</Link>
                                    <button v-if="s.aktif && !s.punya_akun" class="mr-3 text-xs font-semibold text-emerald-600 hover:underline" @click="undang(s)">Undang</button>
                                    <button class="mr-3 text-xs font-semibold text-amber-600 hover:underline" @click="ubahStatus(s)">
                                        {{ s.aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                    <button class="text-xs font-semibold text-rose-600 hover:underline" @click="hapus(s)">Hapus</button>
                                </td>
                            </tr>
                            <tr v-if="!siswa.data.length">
                                <td colspan="6" class="py-14 text-center">
                                    <div class="text-3xl text-slate-300">♙</div>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">Siswa tidak ditemukan</p>
                                    <p class="mt-1 text-xs text-slate-400">Ubah pencarian atau klik "Tambah Siswa".</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginasi -->
                <div class="mt-4 flex flex-col items-center justify-between gap-3 text-xs text-slate-400 sm:flex-row">
                    <span v-if="siswa.total">Menampilkan {{ siswa.from }}-{{ siswa.to }} dari {{ siswa.total }} siswa</span>
                    <span v-else>Tidak ada data</span>

                    <div v-if="siswa.last_page > 1" class="flex flex-wrap items-center gap-1">
                        <template v-for="(l, i) in siswa.links" :key="i">
                            <Link v-if="l.url" :href="l.url" preserve-state class="rounded-lg px-3 py-1.5" :class="l.active ? 'bg-indigo-600 text-white' : 'border hover:bg-slate-50'">{{ labelHalaman(l.label) }}</Link>
                            <span v-else class="rounded-lg border px-3 py-1.5 opacity-40">{{ labelHalaman(l.label) }}</span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </GuruLayout>
</template>
