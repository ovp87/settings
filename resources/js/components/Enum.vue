<script setup>
    import {computed, ref, watch} from 'vue';
    import { Listbox, ListboxButton, ListboxOption, ListboxOptions } from '@headlessui/vue';
    import { CheckIcon, ChevronDownIcon } from '@heroicons/vue/20/solid'
    import InputErrors from "./InputErrors.vue";

    const props = defineProps({
        setting: {
            type: Object,
            required: true,
        },
        disabled: {
            type: Boolean,
            required: false,
            default: false,
        }
    });

    // Find the option object that matches the current value
    const findOption = (value) => {
        if (!props.setting.options || props.setting.options.length === 0) {
            return null;
        }

        // Extract the actual value string from different input formats
        let valueToMatch = value;
        if (value && typeof value === 'object' && value.value) {
            // Value is an EnumOption object/array from backend
            valueToMatch = value.value;
        }

        return props.setting.options.find(opt => opt.value === valueToMatch) || null;
    };

    const selected = ref(findOption(props.setting.value));

    // Watch for changes in setting value (e.g., when loaded from backend)
    watch(() => props.setting.value, (newValue) => {
        selected.value = findOption(newValue);
    });

    // Watch for changes in options (e.g., dynamic options based on other settings)
    watch(() => props.setting.options, (newOptions) => {
        if (!newOptions || newOptions.length === 0) {
            selected.value = null;
            return;
        }

        // Check if current selection is still valid
        const isValid = newOptions.some(opt => opt.value === selected.value?.value);
        if (!isValid) {
            selected.value = null;
        }
    });

    const canEdit = computed(() => {
        return !props.disabled && props.setting.is_editable;
    });

    const emit = defineEmits(['update']);

    function onInput(value) {
        let optionWithValue = props.setting.options.filter(option => option.value === value);
        if (!optionWithValue || optionWithValue.length === 0) {
            return;
        }

        selected.value = optionWithValue[0];

        emit('update', {
            key: props.setting.key,
            value: selected.value.value,
        });
    }
</script>
<template>
    <div>
        <label
            class="text-sm/6 font-medium text-gray-900"
            :for="setting.key"
            :class="{'cursor-not-allowed pointer-events-none': !canEdit, 'cursor-pointer': canEdit}"
        >{{ setting.title }}</label>

        <!-- Show message when no options available -->
        <div v-if="!setting.options || setting.options.length === 0" class="mt-2 text-sm text-gray-500">
            No options available
        </div>

        <!-- Show listbox when options exist -->
        <Listbox v-else :modelValue="selected?.value" @update:modelValue="onInput" :disabled="!canEdit">
            <div class="relative mt-2">
                <div
                    class="inline-flex divide-x divide-[var(--settings-accent-700)] rounded-md outline-hidden transition-opacity"
                    :class="{ 'opacity-50 cursor-not-allowed': !canEdit }"
                >
                    <div class="inline-flex items-center gap-x-1.5 rounded-l-md bg-[var(--settings-accent-600)] px-3 py-2 text-white">
                        <p class="text-sm font-semibold">{{ selected?.title || 'Select...' }}</p>
                    </div>
                    <ListboxButton class="group inline-flex items-center rounded-l-none rounded-r-md bg-[var(--settings-accent-600)] p-2 hover:bg-[var(--settings-accent-700)] focus-visible:outline-2 focus-visible:outline-[var(--settings-accent-400)] disabled:hover:bg-[var(--settings-accent-600)]">
                        <span class="sr-only">change {{ setting.title }}</span>
                        <ChevronDownIcon class="group-disabled:cursor-not-allowed size-5 cursor-pointer text-white forced-colors:text-[Highlight]" aria-hidden="true" />
                    </ListboxButton>
                </div>

                <transition leave-active-class="transition ease-in duration-100" leave-from-class="" leave-to-class="opacity-0">
                    <ListboxOptions class="absolute left-0 z-10 mt-2 w-72 origin-top-right divide-y divide-gray-200 overflow-hidden rounded-md bg-white shadow-lg outline-1 outline-black/5">
                        <ListboxOption as="template" v-for="option in setting.options" :key="option.value" :value="option.value" v-slot="{ active, selected: isSelected }">
                            <li :class="[active ? 'bg-[var(--settings-accent-600)] text-white' : 'text-gray-900', 'cursor-pointer p-4 text-sm select-none']">
                                <div class="flex flex-col">
                                    <div class="flex justify-between">
                                        <p :class="isSelected ? 'font-semibold' : 'font-normal'">{{ option.title }}</p>
                                        <span v-if="isSelected" :class="active ? 'text-white' : 'text-[var(--settings-accent-600)]'">
                                            <CheckIcon class="size-5" aria-hidden="true" />
                                        </span>
                                    </div>
                                    <p :class="[active ? 'text-[var(--settings-accent-200)]' : 'text-gray-500', 'mt-2']">{{ option.description }}</p>
                                </div>
                            </li>
                        </ListboxOption>
                    </ListboxOptions>
                </transition>
            </div>
        </Listbox>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>

