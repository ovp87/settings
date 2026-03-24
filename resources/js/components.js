import BooleanComponent from './components/Boolean.vue';
import TextAreaComponent from './components/TextArea.vue';
import TextComponent from './components/Text.vue';
import IntRangeComponent from "./components/IntRange.vue";
import FloatRangeComponent from "./components/FloatRange.vue";
import EnumComponent from "./components/Enum.vue";
import FileComponent from "./components/File.vue";
import ColorComponent from "./components/Color.vue";
import SecretComponent from "./components/Secret.vue";
import NumberComponent from "./components/Number.vue";
import DateComponent from "./components/Date.vue";
import MultiSelectComponent from "./components/MultiSelect.vue";
import ComboboxComponent from "./components/Combobox.vue";
import TagsComponent from "./components/Tags.vue";
import InfoComponent from "./components/Info.vue";
import SettingsComponent from "./components/Settings.vue";

const registry = {
    boolean: BooleanComponent,
    text_area: TextAreaComponent,
    text: TextComponent,
    int_range: IntRangeComponent,
    float_range: FloatRangeComponent,
    enum: EnumComponent,
    file: FileComponent,
    color: ColorComponent,
    secret: SecretComponent,
    number: NumberComponent,
    date: DateComponent,
    multi_select: MultiSelectComponent,
    combobox: ComboboxComponent,
    tags: TagsComponent,
    info: InfoComponent,
};

export function registerComponents(app) {
    if (!app || typeof app.component !== 'function') {
        throw new Error('Invalid Vue app instance provided to registerComponents');
    }

    try {
        Object.entries(registry).forEach(([type, comp]) => {
            app.component(`oulaa-${type}`, comp);
        });
        // Register the full settings component
        app.component('oulaa-settings', SettingsComponent);
    } catch (error) {
        console.error('Failed to register Oulaa components:', error);
        throw error;
    }
}

/**
 * Register a custom component for a setting type.
 * Use this to add the Image component (requires `cropperjs`):
 *
 *   npm install cropperjs
 *
 *   import { registerComponents, registerComponent } from './vendor/oulaa/settings/components.js';
 *   import ImageComponent from './vendor/oulaa/settings/components/Image.vue';
 *   registerComponents(app);
 *   registerComponent('image', ImageComponent);
 */
export function registerComponent(type, component) {
    registry[type] = component;
}

export function getComponentFor(type) {
    return registry[type] ?? null;
}

// Export individual components
export {
    BooleanComponent,
    TextAreaComponent,
    TextComponent,
    IntRangeComponent,
    FloatRangeComponent,
    EnumComponent,
    FileComponent,
    ColorComponent,
    SecretComponent,
    NumberComponent,
    DateComponent,
    MultiSelectComponent,
    ComboboxComponent,
    TagsComponent,
    InfoComponent,
    SettingsComponent
};

// Export composable
export { useSettings } from './useSettings.js';
