<script setup>
defineProps({
    label: { type: String, required: true },
    required: Boolean,
    error: String,
    hint: String,
});
</script>

<template>
    <label class="block">
        <span class="form-label">{{ label }} <span v-if="required" class="text-rose-500">*</span></span>
        <slot />
        <span v-if="error" class="form-error">{{ error }}</span>
        <span v-else-if="hint" class="subtitle block">{{ hint }}</span>
    </label>
</template>