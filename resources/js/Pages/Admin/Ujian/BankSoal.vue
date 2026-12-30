<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import UjianTabs from '@/Components/UjianTabs.vue';
import Pagination from '@/Components/Pagination.vue';
import BankTable from '@/Components/Ujian/BankTable.vue';
import ImporSoalModal from '@/Components/Ujian/ImporSoalModal.vue';
import { useBankSoal } from '@/Composables/useBankSoal';

const props = defineProps({
    soal: { type: Object, required: true },
    mapelList: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { mapelId, tipe, search, hapus, showImpor, formImpor, bukaImpor, kirimImpor } = useBankSoal(props.filters);
</script>

<template>
    <Head title="Bank Soal" />

    <GuruLayout>
        <template #title>Ujian</template>

        <UjianTabs aktif="bank" />

        <div class="space-y-5">
            <div class="grid grid-cols-3 gap-2 sm:gap-4">
                <div class="summary border-slate-200 bg-white text-slate-500">
                    <div class="summary-value text-slate-800">{{ ringkas.total }}</div>
                    Total soal
                </div>
                <div class="summary border-indigo-100 bg-indigo-50 text-indigo-700">
                    <div class="summary-value">{{ ringkas.pg }}</div>
                    Pilihan ganda
                </div>
                <div class="summary border-violet-100 bg-violet-50 text-violet-700">
                    <div class="summary-value">{{ ringkas.essay }}</div>
                    Essay
                </div>
            </div>

            <div class="card">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                    <label class="lg:w-64">
                        <span class="form-label">Mapel</span>
                        <select v-model="mapelId" class="form-input">
                            <option value="">Semua</option>
                            <option v-for="m in mapelList" :key="m.id" :value="m.id">{{ m.label }}</option>
                        </select>
                    </label>
                    <label class="lg:w-44">
                        <span class="form-label">Jenis</span>
                        <select v-model="tipe" class="form-input">
                            <option value="">Semua</option>
                            <option value="pg">Pilihan ganda</option>
                            <option value="essay">Essay</option>
                        </select>
                    </label>
                    <label class="lg:w-64">
                        <span class="form-label">Cari</span>
                        <input v-model="search" type="text" placeholder="Isi pertanyaan..." class="form-input" />
                    </label>
                    <div class="grid grid-cols-2 gap-2 sm:flex sm:justify-end lg:ml-auto">
                        <button type="button" class="btn btn-outline" @click="bukaImpor">Impor Excel</button>
                        <Link :href="route('admin.ujian.soal.create')" class="btn btn-primary">+ Tambah Soal</Link>
                    </div>
                </div>

                <BankTable :soal="soal.data" @hapus="hapus" />
                <Pagination :paginator="soal" satuan="soal" />
            </div>
        </div>

        <ImporSoalModal v-if="showImpor" :form="formImpor" :mapel-list="mapelList" @kirim="kirimImpor" @tutup="showImpor = false" />
    </GuruLayout>
</template>