<script setup>
import { computed } from 'vue';

const props = defineProps({
    sekolah: Object, namaLaporan: String, keterangan: String,
    kkm: { type: Number, default: null },
    judul: Array, baris: Array,
});

const penandatangan = computed(() => [
    { jabatan: 'Kepala Sekolah', nama: props.sekolah.kepala_sekolah, nip: props.sekolah.nip_kepala_sekolah },
    { jabatan: 'Guru', nama: props.sekolah.nama_guru, nip: props.sekolah.nip_guru },
]);
</script>

<template>
    <section class="cetak rounded-2xl bg-white p-5 shadow">
        <div class="text-center">
            <h2 class="text-lg font-extrabold uppercase">{{ sekolah.nama_sekolah || 'MyRooms' }}</h2>
            <p class="text-xs text-slate-500">{{ sekolah.alamat_sekolah }}<template v-if="sekolah.npsn"> NPSN {{ sekolah.npsn }}</template></p>
            <h3 class="mt-3 font-bold">{{ namaLaporan }}</h3>
            <p class="text-sm">{{ keterangan }}<template v-if="kkm !== null">, KKM {{ kkm }}</template></p>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr>
                        <th v-for="j in judul" :key="j" class="border border-slate-300 bg-slate-100 px-2 py-1">{{ j }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(b, i) in baris" :key="i">
                        <!-- Kolom ketiga (indeks 2) rata kiri, lainnya rata tengah -->
                        <td v-for="(n, k) in b" :key="k" class="border border-slate-300 px-2 py-1" :class="k === 2 ? 'text-left' : 'text-center'">{{ n }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-10 flex justify-between gap-6 text-center text-sm">
            <div v-for="p in penandatangan" :key="p.jabatan">
                {{ p.jabatan }}
                <div class="h-16"></div>
                <strong>{{ p.nama || '....................' }}</strong>
                <p>NIP {{ p.nip }}</p>
            </div>
        </div>
    </section>
</template>