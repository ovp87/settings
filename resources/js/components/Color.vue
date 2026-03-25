<script setup>
import { computed, ref, watch } from 'vue';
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
const allowAlpha = computed(() => Boolean(props.setting.allow_alpha));

// Internal state: split into rgb hex and opacity (0–100)
const hexColor = ref(parseHex(props.setting.value));
const opacity = ref(parseOpacity(props.setting.value));

watch(() => props.setting.value, (v) => {
    hexColor.value = parseHex(v);
    opacity.value = parseOpacity(v);
});

function parseHex(v) {
    if (!v || typeof v !== 'string') return '#000000';
    return v.slice(0, 7).padEnd(7, '0');
}

function parseOpacity(v) {
    if (!v || typeof v !== 'string' || v.length < 9) return 100;
    const aa = v.slice(7, 9);
    return Math.round((parseInt(aa, 16) / 255) * 100);
}

const compositeValue = computed(() => {
    if (allowAlpha.value) {
        const alpha = Math.round((opacity.value / 100) * 255)
            .toString(16)
            .padStart(2, '0');
        return hexColor.value + alpha;
    }
    return hexColor.value;
});

const swatchStyle = computed(() => {
    if (allowAlpha.value && opacity.value < 100) {
        return {
            background: `linear-gradient(${compositeValue.value}, ${compositeValue.value}), repeating-conic-gradient(#d4d4d4 0% 25%, white 0% 50%) 0 0 / 10px 10px`,
        };
    }
    return { backgroundColor: compositeValue.value };
});

const opacityTrackStyle = computed(() => {
    const base = hexColor.value;
    return {
        background: `linear-gradient(to right, ${base}00, ${base}), repeating-conic-gradient(#d4d4d4 0% 25%, white 0% 50%) 0 0 / 8px 8px`,
    };
});

function emitUpdate() {
    emit('update', { key: props.setting.key, value: compositeValue.value });
}

function onPickerInput(e) {
    hexColor.value = e.target.value;
    emitUpdate();
}

function onTextInput(e) {
    const raw = e.target.value;
    if (raw.length >= 7) {
        hexColor.value = raw.slice(0, 7);
    }
    if (allowAlpha.value && raw.length === 9) {
        opacity.value = Math.round((parseInt(raw.slice(7, 9), 16) / 255) * 100);
    }
    emit('update', { key: props.setting.key, value: raw });
}

function onOpacityInput(e) {
    opacity.value = parseInt(e.target.value);
    emitUpdate();
}

const palette = computed(() => props.setting.palette ?? []);
const hasPalette = computed(() => palette.value.length > 0);

function selectPaletteColor(color) {
    if (!canEdit.value) return;
    hexColor.value = parseHex(color);
    opacity.value = parseOpacity(color);
    emitUpdate();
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

        <div class="mt-2">
            <!-- Palette mode -->
            <div v-if="hasPalette" class="flex items-center gap-3">
                <span
                    class="size-10 shrink-0 rounded-lg border border-gray-300"
                    :style="swatchStyle"
                    aria-hidden="true"
                />
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="color in palette"
                        :key="color"
                        type="button"
                        @click="selectPaletteColor(color)"
                        :disabled="!canEdit"
                        class="size-8 rounded-full border-2 transition-all cursor-pointer disabled:cursor-not-allowed disabled:opacity-50"
                        :class="hexColor?.toLowerCase() === color.toLowerCase()
                            ? 'border-[var(--settings-accent-600)] ring-2 ring-[var(--settings-accent-600)] ring-offset-2'
                            : 'border-gray-200 hover:border-gray-400'"
                        :style="{ backgroundColor: color }"
                        :aria-label="`Select color ${color}`"
                        :aria-pressed="hexColor?.toLowerCase() === color.toLowerCase()"
                    />
                </div>
            </div>

            <!-- Free color picker -->
            <div v-else class="flex items-center gap-3">
                <!-- Swatch with embedded native picker -->
                <label
                    :for="`${setting.key}-picker`"
                    class="relative size-10 shrink-0 overflow-hidden rounded-lg border border-gray-300 cursor-pointer"
                    :class="{ 'cursor-not-allowed opacity-50': !canEdit }"
                >
                    <input
                        :id="`${setting.key}-picker`"
                        type="color"
                        :value="hexColor"
                        @input="onPickerInput"
                        :disabled="!canEdit"
                        class="absolute inset-0 size-full cursor-pointer border-0 p-0 opacity-0"
                    />
                    <span class="block size-full" :style="swatchStyle" />
                </label>

                <input
                    :id="setting.key"
                    type="text"
                    :value="compositeValue"
                    @input="onTextInput"
                    :disabled="!canEdit"
                    :maxlength="allowAlpha ? 9 : 7"
                    class="block w-32 rounded-md px-3 py-1.5 font-mono text-sm text-gray-900 uppercase outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-[var(--settings-accent-600)] disabled:bg-[var(--settings-accent-100)] disabled:cursor-not-allowed"
                    :placeholder="allowAlpha ? '#rrggbbaa' : '#rrggbb'"
                    :aria-describedby="setting.description ? `${setting.key}-description` : undefined"
                />
            </div>

            <!-- Opacity slider (shared by both palette and free modes) -->
            <div v-if="allowAlpha" class="mt-2 flex items-center gap-3">
                <div class="relative h-3 w-40 overflow-hidden rounded-full border border-gray-200" :style="opacityTrackStyle">
                    <input
                        type="range"
                        min="0"
                        max="100"
                        :value="opacity"
                        @input="onOpacityInput"
                        :disabled="!canEdit"
                        class="settings-opacity-slider absolute inset-0 h-full w-full cursor-pointer appearance-none bg-transparent disabled:cursor-not-allowed"
                    />
                </div>
                <span class="text-xs font-mono text-gray-500 w-10">{{ opacity }}%</span>
            </div>
        </div>

        <p :id="`${setting.key}-description`" v-if="setting.description" class="mt-2 text-sm text-gray-500">
            {{ setting.description }}
        </p>

        <InputErrors v-if="setting.errors" :errors="setting.errors" />
    </div>
</template>

<style>
.settings-opacity-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: white;
    border: 2px solid var(--settings-accent-600);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    cursor: pointer;
}
.settings-opacity-slider::-moz-range-thumb {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: white;
    border: 2px solid var(--settings-accent-600);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    cursor: pointer;
}
</style>
