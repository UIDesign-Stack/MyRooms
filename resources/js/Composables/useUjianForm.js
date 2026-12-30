import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

export function useUjianForm(props) {
    const editing = props.ujian !== null;
    const terkunci = editing && Boolean(props.ujian.terkunci);
    const semesterId = ref(editing ? props.ujian.semester_id : props.semesterDefault || '');

    const form = useForm({
        judul: props.ujian?.judul ?? '',
        jenis: props.ujian?.jenis ?? 'harian',
        mapel_id: props.ujian?.mapel_id ?? '',
        kelas_ids: props.ujian?.kelas_ids ?? [],
        tanggal: props.ujian?.tanggal ?? '',
        jam: props.ujian?.jam ?? '08:00',
        durasi_menit: props.ujian?.durasi_menit ?? 60,
        komposisi: props.ujian?.komposisi ?? 'campuran',
        bobot_pg: props.ujian?.bobot_pg ?? 60,
        acak_soal: props.ujian?.acak_soal ?? true,
        acak_opsi: props.ujian?.acak_opsi ?? true,
        tampilkan_nilai: props.ujian?.tampilkan_nilai ?? false,
        batas_pindah: props.ujian?.batas_pindah ?? 3,
        diterbitkan: props.ujian?.diterbitkan ?? true,
    });

    let uid = 0;
    const buatSoal = (tipe, dasar = {}) => ({
        uid: ++uid,
        tipe,
        pertanyaan: '',
        bobot: tipe === 'pg' ? 2 : 10,
        opsi: ['', '', '', ''],
        kunci: null,
        kata: [],
        contoh_jawaban: null,
        sumber_id: null,
        ...dasar,
    });

    const soal = ref((props.ujian?.soal ?? []).map((s) => buatSoal(s.tipe, s)));
    const notice = ref('');

    const mapelOpsi = computed(() => props.mapelList.filter((m) => m.semester_id === semesterId.value));
    const kelasOpsi = computed(() => props.mapelList.find((m) => m.id === form.mapel_id)?.kelas ?? []);
    const boleh = (tipe) => form.komposisi === 'campuran' || form.komposisi === tipe;

    watch(semesterId, () => {
        if (!mapelOpsi.value.some((m) => m.id === form.mapel_id)) form.mapel_id = '';
    });
    watch(
        () => form.mapel_id,
        () => {
            form.kelas_ids = form.kelas_ids.filter((id) => kelasOpsi.value.some((k) => k.id === id));
        },
    );
    watch(
        () => form.komposisi,
        (komposisi) => {
            if (terkunci) return;
            if (komposisi === 'campuran') {
                notice.value = '';
                return;
            }
            const sebelum = soal.value.length;
            soal.value = soal.value.filter((s) => s.tipe === komposisi);
            const dibuang = sebelum - soal.value.length;
            notice.value = dibuang
                ? `${dibuang} soal ${komposisi === 'pg' ? 'essay' : 'pilihan ganda'} dihapus karena komposisi diubah.`
                : '';
        },
    );

    function tambahSoal(tipe) {
        if (boleh(tipe)) soal.value.push(buatSoal(tipe));
    }

    const hapusSoal = (i) => soal.value.splice(i, 1);

    function pindah(i, arah) {
        const j = i + arah;
        if (j < 0 || j >= soal.value.length) return;
        [soal.value[i], soal.value[j]] = [soal.value[j], soal.value[i]];
    }

    // Ambil dari bank soal (soal disalin, jadi bisa diubah tanpa memengaruhi bank)
    const bankTersedia = computed(() =>
        props.bank.filter(
            (b) => b.mapel_id === form.mapel_id && boleh(b.tipe) && !soal.value.some((s) => s.sumber_id === b.id),
        ),
    );

    function ambilBank(ids) {
        ids.forEach((id) => {
            const b = props.bank.find((x) => x.id === id);
            soal.value.push(
                buatSoal(b.tipe, {
                    pertanyaan: b.pertanyaan,
                    bobot: b.bobot,
                    opsi: b.tipe === 'pg' ? [...b.opsi] : ['', '', '', ''],
                    kunci: b.kunci,
                    kata: [...b.kata],
                    contoh_jawaban: b.contoh_jawaban,
                    sumber_id: b.id,
                }),
            );
        });
    }

    // Galat dari server untuk soal ke-i, dengan kunci pendek (opsi, kunci, kata, ...)
    function errSoal(i) {
        const awal = `soal.${i}.`;
        return Object.fromEntries(
            Object.entries(form.errors)
                .filter(([k]) => k.startsWith(awal))
                .map(([k, v]) => [k.slice(awal.length), v]),
        );
    }

    function simpan() {
        form.transform((data) => {
            const payload = {
                ...data,
                acak_soal: data.acak_soal ? 1 : 0,
                acak_opsi: data.acak_opsi ? 1 : 0,
                tampilkan_nilai: data.tampilkan_nilai ? 1 : 0,
                diterbitkan: data.diterbitkan ? 1 : 0,
            };

            if (terkunci) {
                delete payload.mapel_id;
                delete payload.kelas_ids;
                delete payload.komposisi;
                delete payload.bobot_pg;
                return payload;
            }

            return {
                ...payload,
                soal: soal.value.map((s) => ({
                    tipe: s.tipe,
                    pertanyaan: s.pertanyaan,
                    bobot: s.bobot,
                    contoh_jawaban: s.contoh_jawaban,
                    sumber_id: s.sumber_id,
                    opsi: s.tipe === 'pg' ? s.opsi : [],
                    kunci: s.tipe === 'pg' ? s.kunci : null,
                    kata: s.tipe === 'essay' ? s.kata : [],
                })),
            };
        });

        if (editing) {
            form.put(route('admin.ujian.update', props.ujian.id), { preserveScroll: true });
        } else {
            form.post(route('admin.ujian.store'), { preserveScroll: true });
        }
    }

    return {
        editing, terkunci, semesterId, form, soal, notice, mapelOpsi, kelasOpsi, bankTersedia,
        boleh, tambahSoal, hapusSoal, pindah, ambilBank, errSoal, simpan,
    };
}