<script setup>
    defineProps({
        errors: {
            type: Array,
            required: true
        }
    })
</script>
<template>
    <ul v-if="Array.isArray(errors) && errors.length > 0" class="mt-2 text-sm text-red-500" role="alert" aria-live="polite">
        <li v-for="(error, index) in errors" :key="index">{{ error }}</li>
    </ul>
</template>
