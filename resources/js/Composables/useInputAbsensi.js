import { computed, reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

const perluAlasan = (status) => status === 'izin' || status === 'sakit';

export function useInputAbsensi(props) {
    const salinSiswa = () => props.siswa.map((s) => ({ ...s }));
    const ambilIsian = (list) => JSON.stringify(list.map((s) => [s.id, s.status, s.alasan]));
    const params = () => ({ mapel: props.mapel.id, kelas: props.kelas.id });

    const tanggal = ref(props.tanggal);
    const daftar = reactive(salinSiswa());
    const search = ref('');
    const submitted = ref(false);
    const form = useForm({});
    const snapshot = ambilIsian(props.siswa);

    const berubah = computed(() => ambilIsian(daftar) !== snapshot);
    const kurangAlasan = computed(() => daftar.filter((s) => perluAlasan(s.status) && !s.alasan?.trim()));
    const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

    const hitung = computed(() => {
        const total = { hadir: 0, izin: 0, sakit: 0, alpa: 0 };
        daftar.forEach((s) => total[s.status]++);
        return total;
    });

    const tampil = computed(() => {
        const q = search.value.toLowerCase();
        return daftar.filter((s) => !q || s.nama.toLowerCase().includes(q) || s.nis.includes(q));
    });

    function setStatus(siswa, status) {
        siswa.status = status;
        if (!perluAlasan(status)) siswa.alasan = '';
    }

    function semuaHadir() {
        daftar.forEach((s) => setStatus(s, 'hadir'));
    }

    function reset() {
        daftar.splice(0, daftar.length, ...salinSiswa());
        submitted.value = false;
    }

    function gantiTanggal() {
        if (berubah.value && !confirm('Perubahan yang belum disimpan akan hilang. Lanjutkan?')) {
            tanggal.value = props.tanggal;
            return;
        }
        router.get(
            route('admin.absensi.input', params()),
            { tanggal: tanggal.value },
            { preserveState: false, preserveScroll: true },
        );
    }

    function simpan() {
        submitted.value = true;
        if (kurangAlasan.value.length) return;

        form.transform(() => ({
            tanggal: props.tanggal,
            siswa: daftar.map((s) => ({ siswa_id: s.id, status: s.status, alasan: s.alasan })),
        })).post(route('admin.absensi.simpan', params()), { preserveScroll: true });
    }

    return {
        tanggal, daftar, search, submitted, form,
        hitung, tampil, kurangAlasan, pesanServer,
        setStatus, semuaHadir, reset, gantiTanggal, simpan,
    };
}