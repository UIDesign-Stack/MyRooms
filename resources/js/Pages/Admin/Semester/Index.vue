<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import SemesterSummary from '@/Components/Semester/SemesterSummary.vue';
import SemesterTable from '@/Components/Semester/SemesterTable.vue';
import { useSemester } from '@/Composables/useSemester';

defineProps({
    semester: { type: Array, default: () => [] },
    ringkas: { type: Object, required: true },
});

const { aktifkan, hapus } = useSemester();
</script>

<template>
    <Head title="Semester" />

    <GuruLayout>
        <template #title>Semester</template>

        <div class="space-y-5">
            <SemesterSummary :ringkas="ringkas" />

            <div class="card">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-400">Hanya satu semester yang bisa aktif pada satu waktu.</p>
                    <Link :href="route('admin.semester.create')" class="btn btn-primary">+ Tambah Semester</Link>
                </div>

                <SemesterTable :semester="semester" @aktifkan="aktifkan" @hapus="hapus" />

                <p class="mt-4 text-xs text-slate-400">Semester yang masih punya mapel tidak bisa dihapus.</p>
            </div>
        </div>
    </GuruLayout>
</template>