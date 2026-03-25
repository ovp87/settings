<script setup>
import { computed, ref, watch } from 'vue';
import InputErrors from './InputErrors.vue';

const props = defineProps({
    setting: {
        type: Object,
        required: true,
    },
    disabled: {
        type: Boolean,
        required: false,
        default: false,
    },
});

const emit = defineEmits(['update']);
const canEdit = computed(() => !props.disabled && Boolean(props.setting.is_editable));
const value = ref(props.setting.value);
const includeTime = computed(() => Boolean(props.setting.include_time));
const inputType = computed(() => includeTime.value ? 'datetime-local' : 'date');

watch(() => props.setting.value, (v) => (value.value = v));

function onInput() {
    emit('update', {
        key: props.setting.key,
        value: value.value || null,
    });
}

function clear() {
    value.value = null;
    emit('update', {
        key: props.setting.key,
        value: null,
    });
}
</script>

<template>
    <div>
        <label
            :for="setting.key"
            class="block text-sm/6 font-medium text-gray-900"
            :class="{ 'cursor-not-allowed': !canEdit }"
        >
            {{ setting.title }}
        </label>

        <div class="mt-2 flex items-center gap-2">
            <input
                :id="setting.key"
                :type="inputType"
                :name="setting.key"
                v-model="value"
                @input="onInput"
                :disabled="!canEdit"
                :min="setting.min || undefined"
                :max="setting.max || undefined"
                class="block rounded-md px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-[var(--settings-accent-600)] sm:text-sm/6 disabled:bg-[var(--settings-accent-100)] disabled:cursor-not-allowed"
                :placeholder="setting.placeholder"
                :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
            />

            <button
                v-if="value && canEdit"
                type="button"
                @click="clear"
                class="text-gray-400 hover:text-gray-600"
                aria-label="Clear date"
            >
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
            {{ setting.description }}
        </p>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>
