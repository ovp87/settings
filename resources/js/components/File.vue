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

    const existing = ref(props.setting.value ?? []);
    const validationMessage = ref('');

    watch(() => props.setting.value, v => (existing.value = v ?? []));

    function onInput(e) {
        const input = e.target;
        const selected = Array.from(input.files ?? []);
        const max = props.setting.max_files ?? 1;
        const accept = props.setting.accept ?? [];
        const maxSize = props.setting.max_size ?? (10 * 1024 * 1024); // 10MB default

        validationMessage.value = '';

        // Client-side MIME type and size filter — UX only.
        // f.type is browser-reported (extension-based) and can be spoofed.
        // The server re-validates using content-based detection (finfo).
        const filtered = selected.filter((f) => {
            const okMime = !accept.length || accept.includes(f.type);
            const okSize = f.size <= maxSize;

            if (!okMime) {
                validationMessage.value += `File "${f.name}" has invalid type. `;
            }
            if (!okSize) {
                validationMessage.value += `File "${f.name}" is too large (${formatFileSize(f.size)}). Max: ${formatFileSize(maxSize)}. `;
            }

            return okMime && okSize;
        });

        const rejected = selected.length - filtered.length;
        if (rejected > 0 && !validationMessage.value) {
            validationMessage.value = `${rejected} file(s) rejected. Allowed types: ${accept.join(', ')}`;
        }

        // Check if adding new files would exceed max count
        const wouldExceedMax = existing.value.length + filtered.length > max;

        if (wouldExceedMax) {
            const available = max - existing.value.length;
            if (available <= 0) {
                validationMessage.value = `Maximum ${max} file(s) allowed. Please remove existing file(s) before adding new ones.`;
                // Clear the file input
                e.target.value = '';
                return;
            } else {
                validationMessage.value = `Can only add ${available} more file(s). Maximum ${max} file(s) allowed. Please remove existing file(s) first if you want to upload different files.`;
                // Clear the file input
                e.target.value = '';
                return;
            }
        }

        // Combine existing file metadata with new File uploads
        const combined = [...existing.value, ...filtered];

        emit('update', { key: props.setting.key, value: combined });
    }

    function removeExisting(index) {
        const updated = [...existing.value];
        updated.splice(index, 1);
        validationMessage.value = '';
        emit('update', { key: props.setting.key, value: updated });
    }

    function formatFileSize(bytes) {
        if (bytes < 1024) return `${bytes}B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)}KB`;
        return `${(bytes / (1024 * 1024)).toFixed(1)}MB`;
    }
</script>

<template>
    <div :class="{ 'cursor-not-allowed': !canEdit, 'cursor-pointer': canEdit }" :data-setting="setting.key">
        <label
            :for="setting.key"
            class="block text-sm/6 font-medium text-gray-900"
            :class="{ 'cursor-not-allowed': !canEdit, 'cursor-pointer': canEdit }"
        >
            {{ setting.title }}
        </label>

        <div class="mt-2 space-y-2">
            <input
                :disabled="!canEdit"
                type="file"
                :id="setting.key"
                :name="setting.key"
                :multiple="(setting.max_files ?? 1) > 1"
                :accept="setting.accept?.join(',') || undefined"
                @change="onInput"
                class="block w-full rounded-md px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-[var(--settings-accent-600)] sm:text-sm/6 cursor-pointer disabled:cursor-not-allowed"
            />

            <div v-if="existing?.length" class="space-y-1">
                <div class="text-xs text-gray-500">Current:</div>
                <ul class="file-list list-disc pl-5 space-y-1">
                    <li v-for="(f, idx) in existing" :key="f.path ?? f.name ?? idx" class="text-sm">
                        <div class="flex items-center gap-2">
                            <a v-if="f.url" :href="f.url" target="_blank" rel="noopener" class="text-[var(--settings-accent-600)] hover:underline">
                                {{ f.original_name || f.name || f.path }}
                            </a>
                            <span v-else>{{ f.original_name || f.name || f.path }}</span>
                            <button
                                v-if="canEdit"
                                type="button"
                                @click="removeExisting(idx)"
                                aria-label="Remove"
                                class="text-xs cursor-pointer text-red-600 hover:underline"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </button>
                        </div>
                        <ul v-if="f.urls && Object.keys(f.urls).length" class="mt-1 pl-3 space-y-0.5">
                            <li v-for="(url, name) in f.urls" :key="name">
                                <a :href="url" target="_blank" rel="noopener" class="text-xs text-[var(--settings-accent-500)] hover:underline">
                                    {{ name }}
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>

            <div v-if="validationMessage" class="text-sm text-amber-600">
                {{ validationMessage }}
            </div>

            <InputErrors v-if="setting.errors" :errors="setting.errors" />
            <p v-if="setting.description" class="text-sm text-gray-500">{{ setting.description }}</p>
        </div>
    </div>
</template>

<style scoped>
    input {
        transition: background-color 0.5s ease, color 0.5s ease;
    }
</style>

