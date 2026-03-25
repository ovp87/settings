<script setup>
import { computed, ref, watch } from 'vue';
import InputErrors from "./InputErrors.vue";

const props = defineProps({
    setting: {
        type: Object,
        required: true
    },
    disabled: {
        type: Boolean,
        required: false,
        default: false
    }
});

const emit = defineEmits(['update']);
const canEdit = computed(() => !props.disabled && Boolean(props.setting.is_editable));
const value = ref(props.setting.value);

watch(() => props.setting.value, v => (value.value = v));

function onInput() {
    // Parse to float to ensure correct type
    const floatValue = parseFloat(value.value);

    emit('update', {
        key: props.setting.key,
        value: isNaN(floatValue) ? props.setting.min ?? 0 : floatValue
    });
}

</script>

<template>
    <div :class="{
      'cursor-not-allowed': !canEdit,
      'cursor-pointer': canEdit
    }">
        <div class="flex items-baseline justify-between">
            <label
                :for="setting.key"
                :class="{
                    'cursor-not-allowed': !canEdit,
                    'cursor-pointer': canEdit
                  }"
                class="block text-sm/6 font-medium text-gray-900"
            >
                {{ setting.title }}
            </label>
            <output :for="setting.key" class="text-sm text-gray-500">{{ value }}</output>
        </div>

        <div class="relative mb-6 mt-2">
            <input
                :disabled="!canEdit"
                type="range"
                :min="setting.min"
                :max="setting.max"
                :step="setting.step"
                :name="setting.key"
                v-model="value"
                @input="onInput"
                :id="setting.key"
                :class="{
                    'bg-[var(--settings-accent-100)]': !canEdit,
                    'bg-white': canEdit
                }"
                class="block w-full rounded-md px-3 py-1.5 text-base text-gray-900 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-[var(--settings-accent-600)] sm:text-sm/6 cursor-pointer disabled:cursor-not-allowed"
                style="accent-color: var(--settings-accent-600)"
                :placeholder="setting.placeholder"
                :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
            />

            <span class="text-sm text-gray-500 absolute start-0 -bottom-6">{{ setting.min_label ?? setting.min }}</span>
            <span class="text-sm text-gray-500 absolute end-0 -bottom-6">{{ setting.max_label ?? setting.max }}</span>

        </div>

        <label :id="`${setting.key}-description`" :class="{'cursor-not-allowed pointer-events-none': !canEdit, 'cursor-pointer': canEdit}" v-if="setting.description" :for="setting.key" class="block mt-2 text-sm text-gray-500">{{ setting.description }}</label>

        <InputErrors v-if="setting.errors" :errors="setting.errors"></InputErrors>
    </div>
</template>

<style scoped>
input {
    transition: background-color 0.5s ease, color 0.5s ease;
}
</style>
