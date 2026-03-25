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
const revealed = ref(false);

watch(() => props.setting.value, (v) => (value.value = v));

function onInput() {
    emit('update', {
        key: props.setting.key,
        value: value.value,
    });
}

function toggleReveal() {
    revealed.value = !revealed.value;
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

        <div class="relative mt-2">
            <input
                :id="setting.key"
                :type="revealed ? 'text' : 'password'"
                :name="setting.key"
                v-model="value"
                @input="onInput"
                :disabled="!canEdit"
                class="block w-full rounded-md px-3 py-1.5 pr-10 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-[var(--settings-accent-600)] sm:text-sm/6 disabled:bg-[var(--settings-accent-100)] disabled:cursor-not-allowed"
                :placeholder="setting.placeholder"
                :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
                autocomplete="off"
            />

            <button
                type="button"
                @click="toggleReveal"
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600"
                :aria-label="revealed ? 'Hide value' : 'Show value'"
            >
                <!-- Eye icon (shown when hidden) -->
                <svg v-if="!revealed" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <!-- Eye-slash icon (shown when revealed) -->
                <svg v-else class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c1.686 0 3.286-.418 4.685-1.157m1.336-.907A10.45 10.45 0 0 0 22.066 12c-1.292-4.338-5.31-7.5-10.066-7.5-1.258 0-2.467.2-3.6.564m-.84.318L3 3m3.56 3.56A9.953 9.953 0 0 0 2.036 12c1.39 4.171 5.327 7.178 9.964 7.178 2.29 0 4.393-.762 6.08-2.046M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm-3 3a3 3 0 0 0 2.121-.879" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18" />
                </svg>
            </button>
        </div>

        <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
            {{ setting.description }}
        </p>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>
