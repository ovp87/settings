<script setup>
import { onErrorCaptured, ref, watch } from 'vue';
import { useSettings } from '../useSettings.js';
import { getComponentFor } from '../components.js';

const props = defineProps({
    initialSettings: {
        type: Object,
        required: true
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
    <div class="gap-y-4 grid">
        <!-- Error Boundary Display -->
        <div v-if="renderError" class="bg-red-50 border border-red-200 rounded p-4 mb-4" role="alert">
            <strong class="text-red-800">Error rendering settings:</strong>
            <p class="text-red-600 text-sm mt-1">{{ renderError.error.message }}</p>
        </div>

        <!-- Settings List -->
        <div v-for="setting in Object.values(settings || {})" :key="setting.key">
            <component
                v-if="getComponentFor(setting.type)"
                :is="getComponentFor(setting.type)"
                :setting="setting"
                @update="onSettingUpdate"
                :disabled="isLoading"
            />
            <div v-else>
                <slot name="unknown-type" :setting="setting">
                    <div class="text-red-500 p-2">
                        Unknown setting type: {{ setting.type }}
                    </div>
                </slot>
            </div>
        </div>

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

