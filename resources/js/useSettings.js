/**
 * Composable for managing Oulaa settings
 * Handles complex request formatting with file uploads and type safety
 */

import { ref } from 'vue';

/**
 * @typedef {Object} SaveResult
 * @property {boolean} success - Whether the save was successful
 * @property {Object} [settings] - Updated settings from server
 * @property {Object} [errors] - Validation errors from server
 * @property {Error} [error] - Error object if save failed
 * @property {string} [message] - Error message
 */

/**
 * Create a settings manager composable
 * @param {Object} initialSettings - Initial settings object from backend
 * @param {string} endpoint - API endpoint for saving settings
 * @returns {Object} Settings composable interface
 */
export function useSettings(initialSettings = {}, endpoint = '/settings', httpClient = null) {
    // Input validation
    if (!initialSettings || typeof initialSettings !== 'object' || Array.isArray(initialSettings)) {
        console.warn('useSettings: initialSettings must be an object, received:', typeof initialSettings);
        initialSettings = {};
    }
    if (typeof endpoint !== 'string' || !endpoint) {
        console.warn('useSettings: endpoint must be a non-empty string, received:', typeof endpoint);
        endpoint = '/settings';
    }

    const settings = ref(initialSettings);
    const errors = ref({});
    const isLoading = ref(false);
    const isSaved = ref(false);
    const layout = ref(null);

    /**
     * Update a single setting value
     * @param {string} key - Setting key
     * @param {*} value - New value
     */
    function updateSetting(key, value) {
        if (!Object.hasOwn(settings.value, key)) {
            console.warn(`useSettings: unknown key "${key}" — update ignored`);
            return;
        }
        // Create new object to ensure reactivity
        settings.value = {
            ...settings.value,
            [key]: {
                ...settings.value[key],
                value
            }
        };
    }

    /**
     * Build the request payload in the format expected by parseRequest()
     * Handles both regular settings and file uploads with proper multipart/form-data
     */
    const fileTypes = ['file', 'image'];

    function buildPayload() {
        const hasFile = Object.values(settings.value).some((s) => fileTypes.includes(s.type));

        if (hasFile) {
            return buildFormDataPayload();
        } else {
            return buildJsonPayload();
        }
    }

    /**
     * Build JSON payload for requests without files
     */
    function serializeValue(setting) {
        // Enum and Combobox values are EnumOption objects on the frontend; send just the string identifier.
        if ((setting.type === 'enum' || setting.type === 'combobox') && setting.value && typeof setting.value === 'object') {
            return setting.value.value;
        }
        return setting.value;
    }

    function buildJsonPayload() {
        return {
            isFormData: false,
            payload: Object.fromEntries(
                Object.entries(settings.value).map(([k, s]) => [k, serializeValue(s)])
            )
        };
    }

    /**
     * Build FormData payload for requests with files
     * Properly separates new file uploads from existing file metadata
     */
    function buildFormDataPayload() {
        const form = new FormData();
        const allSettings = {};

        Object.entries(settings.value).forEach(([key, setting]) => {
            if (fileTypes.includes(setting.type)) {
                const val = setting.value ?? [];
                const values = Array.isArray(val) ? val : [val];

                // Separate actual File uploads from existing file metadata
                const newFiles = [];
                const existingFiles = [];

                values.forEach((f) => {
                    if (!f) return; // Skip null/undefined values

                    if (f instanceof File) {
                        newFiles.push(f);
                    } else {
                        // Existing file metadata - send as JSON
                        existingFiles.push(f);
                    }
                });

                // Always include existing file metadata so the server knows which
                // files to keep. An empty array is an explicit "remove all" signal.
                // The server merges this with any new uploads server-side.
                allSettings[key] = existingFiles;

                // Append new file uploads to FormData
                newFiles.forEach((f) => {
                    form.append(`${key}[]`, f);
                });
            } else {
                // Non-file settings
                allSettings[key] = serializeValue(setting);
            }
        });

        // Send all non-file data as JSON in 'settings' field
        form.append('settings', JSON.stringify(allSettings));

        return {
            isFormData: true,
            payload: form
        };
    }

    /**
     * Save settings to the backend
     * Automatically handles FormData vs JSON based on content
     * @param {Object} [axiosInstance] - Optional axios instance (defaults to window.axios)
     * @returns {Promise<SaveResult>} Result object with success status
     */
    async function save(overrideClient = null) {
        if (isLoading.value) {
            return { success: false, message: 'Save already in progress' };
        }

        const client = overrideClient ?? httpClient ?? window?.axios;

        if (!client) {
            throw new Error('No HTTP client available. Pass an axios instance to useSettings() or ensure window.axios is defined.');
        }

        isLoading.value = true;
        isSaved.value = false;
        errors.value = {}; // Clear previous errors

        try {
            const { isFormData, payload } = buildPayload();
            const config = isFormData
                ? { headers: { 'Content-Type': 'multipart/form-data' } }
                : {};

            const response = await client.post(endpoint, payload, config);

            // Update local state with server response
            if (response.data.settings) {
                settings.value = response.data.settings;
            }
            if (response.data.errors) {
                errors.value = response.data.errors;
            }
            isSaved.value = response.data.saved ?? false;

            return {
                success: Boolean(response.data.saved),
                settings: response.data.settings,
                errors: response.data.errors
            };
        } catch (error) {
            console.error('Failed to save settings:', error);
            isSaved.value = false;

            if (error.response?.data) {
                if (error.response.data.settings) {
                    settings.value = error.response.data.settings;
                }
                if (error.response.data.errors) {
                    errors.value = error.response.data.errors;
                }
            }

            const message = error.response?.data?.message
                || error.message
                || 'Failed to save settings';

            return {
                success: false,
                settings: settings.value,
                errors: errors.value,
                error: error,
                message: message
            };
        } finally {
            isLoading.value = false;
        }
    }

    /**
     * Reset a setting to its default value (if available)
     */
    function resetSetting(key) {
        const setting = settings.value[key];
        if (setting && 'default_value' in setting) {
            updateSetting(key, setting.default_value);
            errors.value = { ...errors.value, [key]: [] };
            isSaved.value = false;
        }
    }

    /**
     * Reset all settings to their default values
     */
    function resetAll() {
        Object.keys(settings.value).forEach(resetSetting);
    }

    return {
        // State
        settings,
        errors,
        isLoading,
        isSaved,
        layout,

        // Actions
        updateSetting,
        save,
        resetSetting,
        resetAll
    };
}

