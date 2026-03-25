<script setup>
import { computed, ref, watch, nextTick } from 'vue';
import { XMarkIcon, CheckIcon } from '@heroicons/vue/20/solid';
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
const tags = ref([...(props.setting.value || [])]);
const input = ref('');
const showDropdown = ref(false);
const activeIndex = ref(-1);
const inputEl = ref(null);

const hasSuggestions = computed(() => (props.setting.suggestions || []).length > 0);
const allowCustom = computed(() => props.setting.allow_custom !== false);

watch(() => props.setting.value, (v) => {
    tags.value = [...(v || [])];
});

const maxReached = computed(() => {
    return props.setting.max_tags != null && tags.value.length >= props.setting.max_tags;
});

const filteredSuggestions = computed(() => {
    if (!hasSuggestions.value) return [];

    const suggestions = props.setting.suggestions || [];
    const q = input.value.toLowerCase();

    return suggestions.filter((s) => {
        // Hide already-selected suggestions
        if (tags.value.includes(s.value)) return false;
        // If no query, show all remaining
        if (!q) return true;
        // Filter by title, value, and description
        return s.title.toLowerCase().includes(q)
            || s.value.toLowerCase().includes(q)
            || (s.description && s.description.toLowerCase().includes(q));
    });
});

// Show a "create" option when the user typed something that isn't a suggestion
const showCreateOption = computed(() => {
    if (!allowCustom.value || !input.value.trim()) return false;
    if (!hasSuggestions.value) return false;
    const trimmed = input.value.trim();
    if (tags.value.includes(trimmed)) return false;
    // Don't show create if the exact value already exists in suggestions
    const suggestions = props.setting.suggestions || [];
    return !suggestions.some((s) => s.value === trimmed || s.title.toLowerCase() === trimmed.toLowerCase());
});

// Total dropdown items count (for arrow key navigation)
const dropdownItemCount = computed(() => filteredSuggestions.value.length + (showCreateOption.value ? 1 : 0));

function addTag(value) {
    const trimmed = value.trim();
    if (!trimmed || !canEdit.value || maxReached.value) return false;
    if (tags.value.includes(trimmed)) return false;

    tags.value.push(trimmed);
    emitUpdate();
    return true;
}

function removeTag(index) {
    if (!canEdit.value) return;
    tags.value.splice(index, 1);
    emitUpdate();
}

function selectSuggestion(suggestion) {
    if (addTag(suggestion.value)) {
        input.value = '';
        activeIndex.value = -1;
        closeDropdown();
    }
}

function createTag() {
    if (addTag(input.value)) {
        input.value = '';
        activeIndex.value = -1;
        closeDropdown();
    }
}

function onKeydown(e) {
    if (showDropdown.value && dropdownItemCount.value > 0) {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex.value = (activeIndex.value + 1) % dropdownItemCount.value;
            return;
        }
        if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex.value = activeIndex.value <= 0 ? dropdownItemCount.value - 1 : activeIndex.value - 1;
            return;
        }
        if (e.key === 'Enter' && activeIndex.value >= 0) {
            e.preventDefault();
            if (activeIndex.value < filteredSuggestions.value.length) {
                selectSuggestion(filteredSuggestions.value[activeIndex.value]);
            } else {
                createTag();
            }
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            closeDropdown();
            return;
        }
    }

    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        if (allowCustom.value || !hasSuggestions.value) {
            if (addTag(input.value)) {
                input.value = '';
                closeDropdown();
            }
        }
    } else if (e.key === 'Backspace' && input.value === '' && tags.value.length > 0) {
        removeTag(tags.value.length - 1);
    }
}

function onInput() {
    activeIndex.value = -1;
    if (hasSuggestions.value) {
        showDropdown.value = true;
    }
}

function onFocus() {
    if (hasSuggestions.value) {
        showDropdown.value = true;
    }
}

function onBlur() {
    // Delay to allow click on dropdown items to register
    setTimeout(() => {
        showDropdown.value = false;
        activeIndex.value = -1;
        if (input.value.trim() && (allowCustom.value || !hasSuggestions.value)) {
            addTag(input.value);
            input.value = '';
        }
    }, 150);
}

function closeDropdown() {
    showDropdown.value = false;
    activeIndex.value = -1;
}

function emitUpdate() {
    emit('update', {
        key: props.setting.key,
        value: [...tags.value],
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

        <div v-if="setting.min_tags || setting.max_tags" class="mt-1 text-xs text-gray-500">
            <span v-if="setting.min_tags && setting.max_tags">
                {{ setting.min_tags }}–{{ setting.max_tags }} tags
            </span>
            <span v-else-if="setting.min_tags">
                At least {{ setting.min_tags }}
            </span>
            <span v-else>
                Up to {{ setting.max_tags }}
            </span>
            <span class="ml-1 text-gray-400">({{ tags.length }})</span>
        </div>

        <div class="relative mt-2">
            <div
                class="flex flex-wrap items-center gap-1.5 rounded-md border px-2 py-1.5 outline-1 -outline-offset-1 outline-gray-300 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-[var(--settings-accent-600)]"
                :class="{ 'bg-[var(--settings-accent-100)] cursor-not-allowed': !canEdit }"
            >
                <span
                    v-for="(tag, index) in tags"
                    :key="tag"
                    class="inline-flex items-center gap-1 rounded-md bg-[var(--settings-accent-50)] px-2 py-0.5 text-sm font-medium text-[var(--settings-accent-700)] ring-1 ring-inset ring-[var(--settings-accent-600)]/20"
                >
                    {{ tag }}
                    <button
                        v-if="canEdit"
                        type="button"
                        @click="removeTag(index)"
                        class="text-[var(--settings-accent-400)] hover:text-[var(--settings-accent-600)]"
                        :aria-label="`Remove ${tag}`"
                    >
                        <XMarkIcon class="size-3.5" />
                    </button>
                </span>

                <input
                    v-if="!maxReached"
                    ref="inputEl"
                    :id="setting.key"
                    v-model="input"
                    type="text"
                    class="min-w-[120px] flex-1 border-0 bg-transparent px-1 py-0.5 text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-0 disabled:cursor-not-allowed"
                    :placeholder="tags.length === 0 ? (setting.placeholder || 'Add a tag...') : ''"
                    :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
                    @keydown="onKeydown"
                    @input="onInput"
                    @focus="onFocus"
                    @blur="onBlur"
                    :disabled="!canEdit"
                    autocomplete="off"
                />
            </div>

            <!-- Suggestions dropdown -->
            <ul
                v-if="showDropdown && (filteredSuggestions.length > 0 || showCreateOption)"
                class="absolute z-10 mt-1 max-h-48 w-full overflow-auto rounded-md bg-white py-1 text-base shadow-lg ring-1 ring-black/5 focus:outline-none sm:text-sm"
            >
                <li
                    v-for="(suggestion, idx) in filteredSuggestions"
                    :key="suggestion.value"
                    @mousedown.prevent="selectSuggestion(suggestion)"
                    class="relative cursor-pointer select-none py-2 pl-3 pr-9"
                    :class="idx === activeIndex ? 'bg-[var(--settings-accent-600)] text-white' : 'text-gray-900'"
                >
                    <div>
                        <span class="block truncate">{{ suggestion.title }}</span>
                        <span
                            v-if="suggestion.description"
                            class="block truncate text-sm"
                            :class="idx === activeIndex ? 'text-[var(--settings-accent-200)]' : 'text-gray-500'"
                        >
                            {{ suggestion.description }}
                        </span>
                    </div>
                </li>

                <!-- Create custom tag option -->
                <li
                    v-if="showCreateOption"
                    @mousedown.prevent="createTag"
                    class="relative cursor-pointer select-none py-2 pl-3 pr-9 border-t border-gray-100"
                    :class="activeIndex === filteredSuggestions.length ? 'bg-[var(--settings-accent-600)] text-white' : 'text-gray-900'"
                >
                    <span class="block truncate italic">
                        {{ input.trim() }}
                    </span>
                </li>
            </ul>
        </div>

        <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
            {{ setting.description }}
        </p>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>
