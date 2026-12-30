import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';

export const BOBOT = [
    { key: 'bobot_tugas', label: 'Tugas harian', hint: 'Rata-rata semua tugas dalam semester' },
    { key: 'bobot_ujian_harian', label: 'Ujian harian', hint: 'Rata-rata semua ujian harian' },
    { key: 'bobot_uts', label: 'Tengah semester', hint: 'Nilai ujian tengah semester' },
    { key: 'bobot_uas', label: 'Akhir semester', hint: 'Nilai ujian akhir semester' },
];

export function usePengaturan(pengaturan) {
    const form = useForm({ ...pengaturan });

    const jumlahBobot = computed(() => BOBOT.reduce((total, { key }) => total + (Number(form[key]) || 0), 0));

    function simpan() {
        form.put(route('admin.pengaturan.update'), { preserveScroll: true });
    }

    return { form, jumlahBobot, simpan };
}