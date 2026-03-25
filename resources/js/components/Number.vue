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

watch(() => props.setting.value, (v) => (value.value = v));

function onInput() {
    const raw = value.value;
    const parsed = raw === '' || raw === null ? null : globalThis.Number(raw);
    emit('update', {
        key: props.setting.key,
        value: parsed,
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

        <div class="mt-2">
            <div class="flex items-stretch rounded-md outline-1 -outline-offset-1 outline-gray-300 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-[var(--settings-accent-600)]"
                 :class="{ 'bg-[var(--settings-accent-100)]': !canEdit }">
                <span
                    v-if="setting.prefix"
                    class="flex items-center pl-3 text-gray-500 sm:text-sm"
                >
                    {{ setting.prefix }}
                </span>

                <input
                    :id="setting.key"
                    type="number"
                    :name="setting.key"
                    v-model="value"
                    @input="onInput"
                    :disabled="!canEdit"
                    :min="setting.min"
                    :max="setting.max"
                    :step="setting.step || 'any'"
                    class="block w-full min-w-0 grow bg-transparent px-3 py-1.5 text-base text-gray-900 placeholder:text-gray-400 focus:outline-none sm:text-sm/6 disabled:cursor-not-allowed"
                    :class="{ '!pl-1': setting.prefix }"
                    :placeholder="setting.placeholder"
                    :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
                />

                <span
                    v-if="setting.suffix"
                    class="flex items-center pr-3 text-gray-500 sm:text-sm"
                >
                    {{ setting.suffix }}
                </span>
            </div>
        </div>

        <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
            {{ setting.description }}
        </p>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>
