<script setup>
import { computed, ref, watch, nextTick, onBeforeUnmount } from 'vue';
import InputErrors from './InputErrors.vue';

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

// Current image — the first (and only) StoredFile from the server, or null
const currentImage = ref(getCurrentUrl());

watch(() => props.setting.value, () => {
    const url = getCurrentUrl();
    // Don't overwrite a local blob preview with null when the value
    // is a pending File upload (which has no .url property yet).
    if (url !== null) {
        currentImage.value = url;
    }
});

function getCurrentUrl() {
    const val = props.setting.value;
    if (!val || !Array.isArray(val) || val.length === 0) return null;
    const file = val[0];
    return file?.url ?? file?.urls?.default ?? null;
}

// File input ref
const fileInput = ref(null);

// Crop modal state
const showCropModal = ref(false);
const cropImageSrc = ref(null);
const cropperContainer = ref(null);
let cropperInstance = null;
const validationMessage = ref('');

function selectFile() {
    if (!canEdit.value) return;
    fileInput.value?.click();
}

function onFileSelected(e) {
    const file = e.target.files?.[0];
    if (!file) return;

    validationMessage.value = '';

    // Client-side MIME check
    const accept = props.setting.accept ?? [];
    if (accept.length && !accept.includes(file.type)) {
        validationMessage.value = `File type "${file.type}" is not allowed.`;
        e.target.value = '';
        return;
    }

    // Client-side size check
    const maxSize = props.setting.max_size;
    if (maxSize && file.size > maxSize) {
        const mb = (bytes) => (bytes / (1024 * 1024)).toFixed(1);
        validationMessage.value = `File is too large (${mb(file.size)}MB). Max: ${mb(maxSize)}MB.`;
        e.target.value = '';
        return;
    }

    openCropper(file);
    e.target.value = '';
}

function onDrop(e) {
    if (!canEdit.value) return;
    const file = e.dataTransfer?.files?.[0];
    if (file) {
        // Reuse the same validation by creating a synthetic flow
        const accept = props.setting.accept ?? [];
        if (accept.length && !accept.includes(file.type)) {
            validationMessage.value = `File type "${file.type}" is not allowed.`;
            return;
        }
        openCropper(file);
    }
}

function openCropper(file) {
    const reader = new FileReader();
    reader.onload = (e) => {
        cropImageSrc.value = e.target.result;
        showCropModal.value = true;
        nextTick(initCropper);
    };
    reader.readAsDataURL(file);
}

async function initCropper() {
    if (cropperInstance) {
        cropperInstance.destroy();
        cropperInstance = null;
    }

    const img = cropperContainer.value;
    if (!img) return;

    const { default: Cropper } = await import('cropperjs');

    const aspectRatio = props.setting.aspect_ratio ?? NaN;

    cropperInstance = new Cropper(img);

    // Wait for cropper to render its shadow DOM elements
    await nextTick();

    const selection = cropperInstance.getCropperSelection();
    if (selection && !isNaN(aspectRatio)) {
        selection.aspectRatio = aspectRatio;
    }
}

async function confirmCrop() {
    if (!cropperInstance) return;

    const selection = cropperInstance.getCropperSelection();
    if (!selection) return;

    const canvasOpts = {};
    if (props.setting.max_width) canvasOpts.width = props.setting.max_width;
    if (props.setting.max_height) canvasOpts.height = props.setting.max_height;

    const canvas = await selection.$toCanvas(canvasOpts);

    canvas.toBlob((blob) => {
        if (!blob) return;

        const file = new File([blob], 'cropped-image.jpg', {
            type: blob.type || 'image/jpeg',
        });

        // Show local preview immediately
        currentImage.value = URL.createObjectURL(blob);

        emit('update', {
            key: props.setting.key,
            value: [file],
        });

        closeCropper();
    }, 'image/jpeg', 0.92);
}

function closeCropper() {
    if (cropperInstance) {
        cropperInstance.destroy();
        cropperInstance = null;
    }
    showCropModal.value = false;
    cropImageSrc.value = null;
}

function removeImage() {
    if (!canEdit.value) return;
    currentImage.value = null;
    validationMessage.value = '';
    emit('update', {
        key: props.setting.key,
        value: [],
    });
}

function onDragOver(e) {
    e.preventDefault();
}

onBeforeUnmount(() => {
    if (cropperInstance) {
        cropperInstance.destroy();
    }
});
</script>

<template>
    <div>
        <label
            class="block text-sm/6 font-medium text-gray-900"
            :class="{ 'cursor-not-allowed': !canEdit }"
        >
            {{ setting.title }}
        </label>

        <div class="mt-2">
            <!-- Current image preview -->
            <div v-if="currentImage" class="relative inline-block">
                <img
                    :src="currentImage"
                    :alt="setting.title"
                    class="max-h-48 rounded-lg border border-gray-200 object-contain"
                />
                <div v-if="canEdit" class="absolute top-2 right-2 flex gap-1">
                    <button
                        type="button"
                        @click="selectFile"
                        class="rounded-full bg-white/90 p-1.5 text-gray-600 shadow-sm hover:bg-white hover:text-gray-900 cursor-pointer"
                        aria-label="Change image"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        @click="removeImage"
                        class="rounded-full bg-white/90 p-1.5 text-red-600 shadow-sm hover:bg-white hover:text-red-700 cursor-pointer"
                        aria-label="Remove image"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Empty state / dropzone -->
            <div
                v-else-if="canEdit"
                @click="selectFile"
                @drop.prevent="onDrop"
                @dragover="onDragOver"
                class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 px-6 py-10 transition-colors hover:border-[var(--settings-accent-400)] hover:bg-[var(--settings-accent-50)]/50"
            >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-10 text-gray-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25a2.25 2.25 0 0 0-2.25-2.25H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" />
                </svg>
                <p class="mt-2 text-sm text-gray-500">Click or drop an image</p>
                <p v-if="setting.aspect_ratio" class="mt-1 text-xs text-gray-400">
                    Aspect ratio: {{ setting.aspect_ratio }}
                </p>
            </div>

            <!-- Non-editable empty state -->
            <div v-else class="rounded-lg border border-gray-200 bg-gray-50 px-6 py-10 text-center text-sm text-gray-400">
                No image set
            </div>

            <!-- Hidden file input -->
            <input
                ref="fileInput"
                type="file"
                :accept="setting.accept?.join(',') || 'image/*'"
                class="hidden"
                @change="onFileSelected"
            />

            <div v-if="validationMessage" class="mt-2 text-sm text-amber-600">
                {{ validationMessage }}
            </div>

            <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
                {{ setting.description }}
            </p>

            <InputErrors v-if="setting.errors" :errors="setting.errors" />
        </div>

        <!-- Crop modal -->
        <Teleport to="body">
            <div
                v-if="showCropModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/60"
                @click.self="closeCropper"
            >
                <div class="mx-4 w-full max-w-2xl rounded-xl bg-white p-6 shadow-2xl">
                    <h3 class="mb-4 text-lg font-medium text-gray-900">Crop image</h3>

                    <div class="max-h-[60vh] overflow-hidden">
                        <img
                            v-if="cropImageSrc"
                            ref="cropperContainer"
                            :src="cropImageSrc"
                            class="block max-w-full"
                            alt="Crop preview"
                        />
                    </div>

                    <div class="mt-4 flex justify-end gap-3">
                        <button
                            type="button"
                            @click="closeCropper"
                            class="rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            @click="confirmCrop"
                            class="rounded-md bg-[var(--settings-accent-600)] px-3 py-2 text-sm font-medium text-white hover:bg-[var(--settings-accent-500)] cursor-pointer"
                        >
                            Apply crop
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

