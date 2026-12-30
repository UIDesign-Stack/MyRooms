import { computed, reactive, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

export function useKoreksi(props) {
    // Nilai dan catatan per jawaban, awalnya dari skor otomatis (atau koreksi guru sebelumnya)
    const nilai = reactive({});
    const semuaJawaban = () => props.siswa.flatMap((s) => Object.values(s.jawaban));
    semuaJawaban().forEach((j) => {
        nilai[j.id] = { skor: j.nilai, catatan: j.catatan };
    });

    const aktif = ref(0);
    const soal = computed(() => props.soalList[aktif.value]);
    const submitted = ref(false);
    const form = useForm({});

    const entri = (s) => s.jawaban[soal.value.id];
    const diubah = (j) => Number(nilai[j.id].skor) !== Number(j.saran);
    const diLuarRentang = (skor, maks) => skor === '' || skor === null || Number(skor) < 0 || Number(skor) > maks;
    const salah = (j) => diLuarRentang(nilai[j.id].skor, soal.value.bobot);

    const adaSalah = computed(() =>
        props.siswa.some((s) =>
            Object.entries(s.jawaban).some(([soalId, j]) => {
                const maks = props.soalList.find((x) => x.id === Number(soalId))?.bobot ?? 0;
                return diLuarRentang(nilai[j.id].skor, maks);
            }),
        ),
    );

    const rata = computed(() => {
        const skor = props.siswa.map(entri).filter(Boolean).map((j) => Number(nilai[j.id].skor));
        return skor.length ? Math.round((skor.reduce((a, b) => a + b, 0) / skor.length) * 10) / 10 : 0;
    });

    const jumlahDiubah = computed(() => semuaJawaban().filter(diubah).length);
    const pesanServer = computed(() => Object.values(form.errors)[0] ?? null);

    function pakaiSaran(j) {
        nilai[j.id].skor = j.saran;
    }

    function pakaiSemuaSaran() {
        semuaJawaban().forEach(pakaiSaran);
    }

    function simpan() {
        submitted.value = true;
        if (adaSalah.value) return;

        form.transform(() => ({
            nilai: semuaJawaban().map((j) => ({
                jawaban_id: j.id,
                skor: Number(nilai[j.id].skor),
                catatan: nilai[j.id].catatan || null,
            })),
        })).post(route('admin.ujian.koreksi.simpan', props.ujian.id), { preserveScroll: true });
    }

    return {
        nilai, aktif, soal, submitted, form, rata, adaSalah, jumlahDiubah, pesanServer,
        entri, diubah, salah, pakaiSaran, pakaiSemuaSaran, simpan,
    };
}