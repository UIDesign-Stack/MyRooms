<script setup>
import { Head } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import { useDashboard } from '@/Composables/useDashboard';
import WelcomeBanner from '@/Components/Dashboard/WelcomeBanner.vue';
import StudentSummary from '@/Components/Dashboard/StudentSummary.vue';
import StatsGrid from '@/Components/Dashboard/StatsGrid.vue';
import QuickAccess from '@/Components/Dashboard/QuickAccess.vue';
import AttendanceCard from '@/Components/Dashboard/AttendanceCard.vue';
import GradingCard from '@/Components/Dashboard/GradingCard.vue';

const props = defineProps({
    stats: { type: Object, default: () => ({ siswa: 0, kelas: 0, mapel: 0, ujian: 0 }) },
    absensi: { type: Object, default: () => ({ hadir: 0, izin: 0, sakit: 0, alpa: 0 }) },
    perluDinilai: { type: Array, default: () => [] },
    // Khusus siswa
    kehadiranSaya: { type: Object, default: () => ({ hadir: 0, izin: 0, sakit: 0, alpa: 0 }) },
    nilaiSaya: { type: Array, default: () => [] },
});

const { isAdmin, canSeeAttendance, canGrade, shortcuts, totalAbsen, bars } = useDashboard(props);
</script>

<template>
    <Head title="Dashboard" />

    <GuruLayout>
        <template #title>Dashboard</template>

        <div class="page">
            <WelcomeBanner :is-admin="isAdmin" />

            <StatsGrid v-if="isAdmin" :stats="stats" />
            <StudentSummary v-else :kehadiran-saya="kehadiranSaya" :nilai-saya="nilaiSaya" />

            <QuickAccess v-if="shortcuts.length" :shortcuts="shortcuts" />

            <section v-if="canSeeAttendance || canGrade" class="grid-panels">
                <AttendanceCard v-if="canSeeAttendance" :bars="bars" :total="totalAbsen" />
                <GradingCard v-if="canGrade" :items="perluDinilai" />
            </section>

            <footer class="page-footer">MyRooms School Management System</footer>
        </div>
    </GuruLayout>
</template>