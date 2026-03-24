<script setup>
defineProps({
    setting: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <div>
        <h3 class="text-sm/6 font-medium text-gray-900">
            {{ setting.title }}
        </h3>
        <p v-if="setting.description" class="mt-1 text-sm text-gray-500">
            {{ setting.description }}
        </p>
    </div>
</template>
