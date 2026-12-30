<script setup>
import { Head } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import DataSekolah from '@/Components/Pengaturan/DataSekolah.vue';
import Penandatangan from '@/Components/Pengaturan/Penandatangan.vue';
import Kkm from '@/Components/Pengaturan/Kkm.vue';
import Bobot from '@/Components/Pengaturan/Bobot.vue';
import { usePengaturan } from '@/Composables/usePengaturan';

const props = defineProps({
    pengaturan: { type: Object, required: true },
    kelasTanpaTingkat: { type: Array, default: () => [] },
});

const { form, jumlahBobot, simpan } = usePengaturan(props.pengaturan);
</script>

<template>
    <Head title="Pengaturan" />

    <GuruLayout>
        <template #title>Pengaturan</template>

        <form class="mx-auto max-w-3xl space-y-5" @submit.prevent="simpan">
            <DataSekolah :form="form" />
            <Penandatangan :form="form" />
            <Kkm :form="form" :kelas-tanpa-tingkat="kelasTanpaTingkat" />
            <Bobot :form="form" :jumlah="jumlahBobot" />

            <div class="flex flex-col sm:flex-row sm:justify-end">
                <button type="submit" class="btn btn-primary" :disabled="form.processing || jumlahBobot !== 100">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                </button>
            </div>
        </form>
    </GuruLayout>
</template>