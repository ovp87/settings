<script setup>
import { onErrorCaptured, ref, watch, computed } from 'vue';
import { useSettings } from '../useSettings.js';
import { getComponentFor } from '../components.js';

const props = defineProps({
    initialSettings: {
        type: Object,
        required: true
    },
    layout: {
        type: Array,
        default: null,
    },
    endpoint: {
        type: String,
        default: '/settings'
    },
    saveButtonText: {
        type: String,
        default: 'Save'
    },
    showSaveButton: {
        type: Boolean,
        default: true
    }
});

const emit = defineEmits(['saved', 'error', 'update', 'beforeSave']);

const { settings, errors, isLoading, isSaved, updateSetting, save } = useSettings(
    props.initialSettings,
    props.endpoint
);

// Re-sync when the parent provides new data (e.g. Inertia partial reloads)
watch(() => props.initialSettings, (newSettings) => {
    settings.value = newSettings;
});

const renderError = ref(null);

// Catch errors during component rendering
onErrorCaptured((err, instance, info) => {
    console.error('Error rendering setting component:', err, info);
    renderError.value = { error: err, info };
    emit('error', { error: err, info });
    return false; // Prevent error from propagating
});

/**
 * Evaluate a condition against current settings values.
 */
function evaluateCondition(condition) {
    if (!condition) return true;

    const depSetting = settings.value[condition.key];
    if (!depSetting) return true;

    // Unwrap Enum/Combobox objects — backend stores the string identifier,
    // but the frontend value may be the full {value, title, ...} object.
    const raw = depSetting.value;
    const val = (raw && typeof raw === 'object' && !Array.isArray(raw) && 'value' in raw) ? raw.value : raw;

    switch (condition.operator) {
        case 'equals':       return val == condition.value;
        case 'not_equals':   return val != condition.value;
        case 'in':           return Array.isArray(condition.value) && condition.value.includes(val);
        case 'not_in':       return Array.isArray(condition.value) && !condition.value.includes(val);
        case 'truthy':       return Array.isArray(val) ? val.length > 0 : !!val;
        case 'falsy':        return Array.isArray(val) ? val.length === 0 : !val;
        case 'contains':     return Array.isArray(val) && val.includes(condition.value);
        case 'not_contains': return !Array.isArray(val) || !val.includes(condition.value);
        default:             return true;
    }
}

function isSettingVisible(key) {
    const setting = settings.value[key];
    if (!setting || !setting.condition) return true;
    return evaluateCondition(setting.condition);
}

/**
 * Check if a group has any visible children.
 */
function isGroupVisible(group) {
    if (!group.children) return true;
    return group.children.some(child => {
        if (child.type === 'setting') return isSettingVisible(child.key);
        if (child.type === 'group') return isGroupVisible(child);
        return true;
    });
}

/**
 * Derive layout: use provided layout prop, or fall back to flat setting keys.
 */
const effectiveLayout = computed(() => {
    if (props.layout && props.layout.length > 0) return props.layout;
    // Flat fallback: one entry per setting
    return Object.keys(settings.value || {}).map(key => ({ type: 'setting', key }));
});

function onSettingUpdate({ key, value }) {
    updateSetting(key, value);
    emit('update', { key, value });
}

async function saveSettings() {
    let cancelled = false;
    emit('beforeSave', { cancel: () => { cancelled = true; } });
    if (cancelled) return;

    const result = await save();

    if (result.success) {
        emit('saved', result);
    } else {
        emit('error', result);
    }
}

// Expose composable state and methods for parent access
defineExpose({
    settings,
    errors,
    isLoading,
    isSaved,
    updateSetting,
    save: saveSettings
});
</script>

<template>
    <div class="gap-y-6 grid">
        <!-- Error Boundary Display -->
        <div v-if="renderError" class="bg-red-50 border border-red-200 rounded p-4 mb-4" role="alert">
            <strong class="text-red-800">Error rendering settings:</strong>
            <p class="text-red-600 text-sm mt-1">{{ renderError.error.message }}</p>
        </div>

        <!-- Layout-driven rendering -->
        <template v-for="item in effectiveLayout" :key="item.key || item.id">
            <!-- Standalone setting -->
            <template v-if="item.type === 'setting' && settings[item.key]">
                <Transition
                    v-if="settings[item.key].condition"
                    enter-active-class="oulaa-reveal-enter-active"
                    leave-active-class="oulaa-reveal-leave-active"
                    enter-from-class="oulaa-reveal-enter-from"
                    leave-to-class="oulaa-reveal-leave-to"
                >
                    <div v-if="isSettingVisible(item.key)">
                        <component
                            v-if="getComponentFor(settings[item.key].type)"
                            :is="getComponentFor(settings[item.key].type)"
                            :setting="settings[item.key]"
                            @update="onSettingUpdate"
                            :disabled="isLoading"
                        />
                    </div>
                </Transition>
                <div v-else-if="!settings[item.key].condition">
                    <component
                        v-if="getComponentFor(settings[item.key].type)"
                        :is="getComponentFor(settings[item.key].type)"
                        :setting="settings[item.key]"
                        @update="onSettingUpdate"
                        :disabled="isLoading"
                    />
                    <div v-else>
                        <slot name="unknown-type" :setting="settings[item.key]">
                            <div class="text-red-500 p-2">
                                Unknown setting type: {{ settings[item.key].type }}
                            </div>
                        </slot>
                    </div>
                </div>
            </template>

            <!-- Group -->
            <template v-else-if="item.type === 'group' && isGroupVisible(item)">
                <slot :name="`group-${item.id}`" :group="item" :settings="settings" :is-loading="isLoading">
                    <fieldset class="border border-gray-200 rounded-lg p-4">
                        <slot :name="`group-header-${item.id}`" :group="item">
                            <legend v-if="item.title" class="px-2 text-sm font-medium text-gray-900">
                                {{ item.title }}
                            </legend>
                            <p v-if="item.description" class="text-sm text-gray-500 mb-4">
                                {{ item.description }}
                            </p>
                        </slot>
                        <div class="gap-y-6 grid">
                            <template v-for="child in item.children" :key="child.key || child.id">
                                <Transition
                                    v-if="child.type === 'setting' && settings[child.key]?.condition"
                                    enter-active-class="oulaa-reveal-enter-active"
                                    leave-active-class="oulaa-reveal-leave-active"
                                    enter-from-class="oulaa-reveal-enter-from"
                                    leave-to-class="oulaa-reveal-leave-to"
                                >
                                    <div v-if="isSettingVisible(child.key) && settings[child.key]">
                                        <component
                                            v-if="getComponentFor(settings[child.key].type)"
                                            :is="getComponentFor(settings[child.key].type)"
                                            :setting="settings[child.key]"
                                            @update="onSettingUpdate"
                                            :disabled="isLoading"
                                        />
                                    </div>
                                </Transition>
                                <div v-else-if="child.type === 'setting' && !settings[child.key]?.condition && settings[child.key]">
                                    <component
                                        v-if="getComponentFor(settings[child.key].type)"
                                        :is="getComponentFor(settings[child.key].type)"
                                        :setting="settings[child.key]"
                                        @update="onSettingUpdate"
                                        :disabled="isLoading"
                                    />
                                    <div v-else>
                                        <slot name="unknown-type" :setting="settings[child.key]">
                                            <div class="text-red-500 p-2">
                                                Unknown setting type: {{ settings[child.key].type }}
                                            </div>
                                        </slot>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </fieldset>
                </slot>
            </template>
        </template>

        <!-- Save Button Slot or Default -->
        <slot name="actions" :save="saveSettings" :is-loading="isLoading" :is-saved="isSaved">
            <button
                v-if="showSaveButton"
                @click="saveSettings"
                :disabled="isLoading"
            >
                {{ isLoading ? 'Saving...' : saveButtonText }}
            </button>
        </slot>
    </div>
</template>

<style>
.oulaa-reveal-enter-active,
.oulaa-reveal-leave-active {
    display: grid;
    grid-template-rows: 1fr;
    transition: grid-template-rows 200ms ease, opacity 200ms ease;
}

.oulaa-reveal-enter-from,
.oulaa-reveal-leave-to {
    grid-template-rows: 0fr;
    opacity: 0;
}

.oulaa-reveal-enter-active > *,
.oulaa-reveal-leave-active > * {
    overflow: hidden;
}
</style>
