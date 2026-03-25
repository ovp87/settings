<script setup>
import { computed, ref, watch } from 'vue';
import {
    Combobox as HeadlessCombobox,
    ComboboxButton,
    ComboboxInput,
    ComboboxOption,
    ComboboxOptions,
} from '@headlessui/vue';
import { CheckIcon, ChevronUpDownIcon, XMarkIcon } from '@heroicons/vue/20/solid';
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
const searchUrl = computed(() => props.setting.search_url);
const isRemote = computed(() => Boolean(searchUrl.value));

const selected = ref(null);
const query = ref('');
const remoteOptions = ref([]);
const isSearching = ref(false);
const debounceTimer = ref(null);

const findOption = (value) => {
    if (!value) return null;

    const opts = remoteOptions.value.length ? remoteOptions.value : (props.setting.options || []);
    let valueToMatch = value;
    if (typeof value === 'object' && value.value) {
        valueToMatch = value.value;
    }

    const found = opts.find((opt) => opt.value === valueToMatch);
    if (found) return found;

    // Value is a full option object (e.g. reloaded from server) but not in
    // any local list yet — use it directly so we don't lose the selection.
    if (typeof value === 'object' && value.value && value.title) {
        return value;
    }

    return null;
};

selected.value = findOption(props.setting.value);

watch(() => props.setting.value, (newValue) => {
    selected.value = findOption(newValue);
});

// Client-side filtered options (used when no search_url)
const filteredOptions = computed(() => {
    if (isRemote.value) return remoteOptions.value;

    const opts = props.setting.options || [];
    if (query.value === '') return opts;

    const q = query.value.toLowerCase();
    return opts.filter((opt) => {
        return opt.title.toLowerCase().includes(q)
            || (opt.description && opt.description.toLowerCase().includes(q))
            || opt.value.toLowerCase().includes(q);
    });
});

async function fetchOptions(q) {
    if (!searchUrl.value) return;

    isSearching.value = true;
    try {
        const client = window?.axios;
        if (!client) return;

        const separator = searchUrl.value.includes('?') ? '&' : '?';
        const url = `${searchUrl.value}${separator}query=${encodeURIComponent(q)}`;
        const response = await client.get(url);
        remoteOptions.value = response.data || [];
    } catch (e) {
        console.error('Combobox search failed:', e);
        remoteOptions.value = [];
    } finally {
        isSearching.value = false;
    }
}

function onQueryChange(e) {
    query.value = e.target.value;

    if (!isRemote.value) return;

    clearTimeout(debounceTimer.value);
    if (query.value.length === 0) {
        remoteOptions.value = [];
        isSearching.value = false;
        return;
    }
    isSearching.value = true;
    debounceTimer.value = setTimeout(() => fetchOptions(query.value), 300);
}

function onSelect(option) {
    selected.value = option;
    query.value = '';
    emit('update', {
        key: props.setting.key,
        value: option?.value ?? null,
    });
}

function clear() {
    selected.value = null;
    query.value = '';
    remoteOptions.value = [];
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

        <HeadlessCombobox
            as="div"
            class="mt-2"
            :modelValue="selected"
            @update:modelValue="onSelect"
            :disabled="!canEdit"
            nullable
        >
            <div class="relative">
                <ComboboxInput
                    :id="setting.key"
                    class="block w-full rounded-md py-1.5 pl-3 pr-16 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-[var(--settings-accent-600)] sm:text-sm/6 disabled:bg-[var(--settings-accent-100)] disabled:cursor-not-allowed"
                    :displayValue="(opt) => opt?.title ?? ''"
                    @change="onQueryChange"
                    :placeholder="setting.placeholder || 'Search...'"
                    :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
                    autocomplete="off"
                />

                <div class="absolute inset-y-0 right-0 flex items-center pr-2 gap-1">
                    <svg v-if="isSearching" class="size-4 animate-spin text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                    </svg>
                    <button
                        v-if="selected && canEdit"
                        type="button"
                        @click.stop="clear"
                        class="text-gray-400 hover:text-gray-600"
                        aria-label="Clear selection"
                    >
                        <XMarkIcon class="size-4" />
                    </button>
                    <ComboboxButton class="text-gray-400 hover:text-gray-600">
                        <ChevronUpDownIcon class="size-5" />
                    </ComboboxButton>
                </div>

                <ComboboxOptions
                    class="absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-md bg-white py-1 text-base shadow-lg ring-1 ring-black/5 focus:outline-none sm:text-sm"
                >
                    <div
                        v-if="filteredOptions.length === 0 && query !== '' && !isSearching"
                        class="flex items-center justify-center py-3 text-gray-400"
                    >
                        <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 18 12-12" />
                        </svg>
                    </div>

                    <div
                        v-if="isSearching"
                        class="flex items-center justify-center py-3"
                    >
                        <svg class="size-5 animate-spin text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                    </div>

                    <ComboboxOption
                        v-for="option in filteredOptions"
                        :key="option.value"
                        :value="option"
                        v-slot="{ active, selected: isSelected }"
                        as="template"
                    >
                        <li
                            class="relative cursor-pointer select-none py-2 pl-3 pr-9"
                            :class="active ? 'bg-[var(--settings-accent-600)] text-white' : 'text-gray-900'"
                        >
                            <div>
                                <span class="block truncate" :class="isSelected ? 'font-semibold' : 'font-normal'">
                                    {{ option.title }}
                                </span>
                                <span
                                    v-if="option.description"
                                    class="block truncate text-sm"
                                    :class="active ? 'text-[var(--settings-accent-200)]' : 'text-gray-500'"
                                >
                                    {{ option.description }}
                                </span>
                            </div>

                            <span
                                v-if="isSelected"
                                class="absolute inset-y-0 right-0 flex items-center pr-4"
                                :class="active ? 'text-white' : 'text-[var(--settings-accent-600)]'"
                            >
                                <CheckIcon class="size-5" />
                            </span>
                        </li>
                    </ComboboxOption>
                </ComboboxOptions>
            </div>
        </HeadlessCombobox>

        <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
            {{ setting.description }}
        </p>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>
