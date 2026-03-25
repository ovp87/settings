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
        emit('update', {
            key: props.setting.key,
            value: value.value
        });
    }

</script>

<template>
    <div :class="{
      'cursor-not-allowed': !canEdit,
      'cursor-pointer': canEdit
    }">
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

        <div class="mt-2">
            <input
                :disabled="!canEdit"
                type="text"
                :name="setting.key"
                v-model="value"
                @input="onInput"
                :id="setting.key"
                :maxlength="setting.max_length || undefined"
                :class="{
                    'bg-[var(--settings-accent-100)]': !canEdit,
                    'bg-white': canEdit
                }"
                class="block w-full rounded-md px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-[var(--settings-accent-600)] sm:text-sm/6 cursor-pointer disabled:cursor-not-allowed"
                :placeholder="setting.placeholder"
                :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
            />

            <div v-if="setting.max_length" class="text-xs text-gray-500 mt-1">
                {{ value?.length ?? 0 }} / {{ setting.max_length }} characters
            </div>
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
