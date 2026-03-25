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
const selected = ref([...(props.setting.value || [])]);

watch(() => props.setting.value, (v) => {
    selected.value = [...(v || [])];
});

const selectionCount = computed(() => selected.value.length);
const maxReached = computed(() => {
    return props.setting.max_selections != null && selectionCount.value >= props.setting.max_selections;
});

function isSelected(optionValue) {
    return selected.value.includes(optionValue);
}

function toggle(optionValue) {
    if (!canEdit.value) return;

    const idx = selected.value.indexOf(optionValue);
    if (idx >= 0) {
        selected.value.splice(idx, 1);
    } else {
        if (maxReached.value) return;
        selected.value.push(optionValue);
    }

    emit('update', {
        key: props.setting.key,
        value: [...selected.value],
    });
}
</script>

<template>
    <div>
        <label
            class="block text-sm/6 font-medium text-gray-900"
            :class="{ 'cursor-not-allowed': !canEdit }"
        >
            {{ setting.title }}
        </label>

        <div v-if="setting.min_selections || setting.max_selections" class="mt-1 text-xs text-gray-500">
            <span v-if="setting.min_selections && setting.max_selections">
                Select {{ setting.min_selections }}–{{ setting.max_selections }} options
            </span>
            <span v-else-if="setting.min_selections">
                Select at least {{ setting.min_selections }}
            </span>
            <span v-else>
                Select up to {{ setting.max_selections }}
            </span>
            <span class="ml-1 text-gray-400">({{ selectionCount }} selected)</span>
        </div>

        <fieldset class="mt-2" :disabled="!canEdit">
            <div class="space-y-2">
                <label
                    v-for="option in setting.options"
                    :key="option.value"
                    class="flex items-start gap-3 rounded-md border px-3 py-2.5 transition-colors cursor-pointer"
                    :class="[
                        isSelected(option.value)
                            ? 'border-[var(--settings-accent-600)] bg-[var(--settings-accent-50)]'
                            : 'border-gray-200 hover:border-gray-300',
                        !canEdit ? 'cursor-not-allowed opacity-60' : '',
                        maxReached && !isSelected(option.value) ? 'opacity-40 cursor-not-allowed' : '',
                    ]"
                >
                    <input
                        type="checkbox"
                        :value="option.value"
                        :checked="isSelected(option.value)"
                        @change="toggle(option.value)"
                        :disabled="!canEdit || (maxReached && !isSelected(option.value))"
                        class="mt-0.5 size-4 rounded border-gray-300 focus:ring-[var(--settings-accent-600)] disabled:cursor-not-allowed"
                        style="accent-color: var(--settings-accent-600)"
                    />
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900">{{ option.title }}</p>
                        <p v-if="option.description" class="text-sm text-gray-500">{{ option.description }}</p>
                    </div>
                </label>
            </div>
        </fieldset>

        <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
            {{ setting.description }}
        </p>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>
