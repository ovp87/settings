<script setup>
import { ref, watch, computed } from 'vue';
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

const canEdit = computed(() => {
    return !props.disabled && props.setting.is_editable;
})
const emit = defineEmits(['update']);

const checked = ref(Boolean(props.setting.value));
watch(() => props.setting.value, v => (checked.value = Boolean(v)));

function onChange(e) {
    const target = e.target;
    checked.value = target.checked;
    emit('update', {
        key: props.setting.key,
        value: checked.value,
    });
}
</script>

<template>
    <div
        :class="{
            'cursor-not-allowed': !canEdit,
            'cursor-pointer': canEdit
        }"
        class="grid gap-y-2 sm:flex items-center justify-between"
    >
        <span class="flex grow flex-col">
          <label
              class="text-sm/6 font-medium text-gray-900"
              :for="setting.key"
              :class="{'cursor-not-allowed pointer-events-none': !canEdit, 'cursor-pointer': canEdit}"
          >{{ setting.title }}</label>
          <label :id="`${setting.key}-description`" :class="{'cursor-not-allowed pointer-events-none': !canEdit, 'cursor-pointer': canEdit}" v-if="setting.description" :for="setting.key" class="block mt-2 text-sm text-gray-500">{{ setting.description }}</label>
        </span>
        <div
            :class="{
                'bg-[var(--settings-accent-100)] cursor-not-allowed pointer-events-none': !canEdit,
                'has-checked:bg-[var(--settings-accent-600)] cursor-pointer': canEdit
            }"
            class="group relative inline-flex w-11 shrink-0 rounded-full bg-gray-200 p-0.5 inset-ring inset-ring-gray-900/5 outline-offset-2 outline-[var(--settings-accent-600)] transition-colors duration-200 ease-in-out has-focus-visible:outline-2"
            role="presentation"
        >
            <span class="size-5 rounded-full bg-white shadow-xs ring-1 ring-gray-900/5 transition-transform duration-200 ease-in-out group-has-checked:translate-x-5"></span>
            <input
                :disabled="!canEdit"
                type="checkbox"
                :id="setting.key"
                :name="setting.key"
                :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
                :checked="checked"
                @change="onChange"
                :class="[
                  'absolute inset-0 appearance-none focus:outline-hidden',
                  !canEdit ? 'cursor-not-allowed pointer-events-none' : 'cursor-pointer'
                ]"
                :aria-disabled="!canEdit"
            />
        </div>

        <InputErrors v-if="setting.errors" :errors="setting.errors"></InputErrors>
    </div>
</template>

<style scoped>
    div {
        transition: background-color 0.5s ease, color 0.5s ease;
    }
</style>

