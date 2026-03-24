import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import ComboboxComponent from '../../resources/js/components/Combobox.vue';

describe('Combobox Component', () => {
    const createOptions = () => [
        { value: 'no', title: 'Norway', description: 'Northern Europe' },
        { value: 'se', title: 'Sweden', description: 'Northern Europe' },
        { value: 'dk', title: 'Denmark', description: 'Northern Europe' },
        { value: 'us', title: 'United States', description: 'North America' },
    ];

    const createSetting = (overrides = {}) => ({
        key: 'test_combo',
        title: 'Country',
        description: 'Select your country',
        type: 'combobox',
        value: { value: 'no', title: 'Norway', description: 'Northern Europe' },
        is_editable: true,
        is_sensitive: false,
        errors: null,
        options: createOptions(),
        placeholder: 'Search countries...',
        search_url: null,
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('label').text()).toBe('Country');
        expect(wrapper.text()).toContain('Select your country');
    });

    it('mounts successfully', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.exists()).toBe(true);
    });

    it('initializes with correct selected value', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.vm.selected).toBeDefined();
        expect(wrapper.vm.selected.value).toBe('no');
    });

    it('initializes with null when no value', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ value: null }) },
        });

        expect(wrapper.vm.selected).toBeNull();
    });

    it('handles value as string', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ value: 'se' }) },
        });

        expect(wrapper.vm.selected).toBeDefined();
        expect(wrapper.vm.selected.value).toBe('se');
    });

    it('updates when setting.value changes', async () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.vm.selected.value).toBe('no');

        await wrapper.setProps({
            setting: createSetting({
                value: { value: 'dk', title: 'Denmark', description: 'Northern Europe' },
            }),
        });

        expect(wrapper.vm.selected.value).toBe('dk');
    });

    it('filters options by query (client-side)', async () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        wrapper.vm.query = 'norway';

        expect(wrapper.vm.filteredOptions).toHaveLength(1);
        expect(wrapper.vm.filteredOptions[0].value).toBe('no');
    });

    it('filters by description too', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        wrapper.vm.query = 'north america';

        expect(wrapper.vm.filteredOptions).toHaveLength(1);
        expect(wrapper.vm.filteredOptions[0].value).toBe('us');
    });

    it('returns all options when query is empty', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        wrapper.vm.query = '';

        expect(wrapper.vm.filteredOptions).toHaveLength(4);
    });

    it('shows clear button when value is selected', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('button[aria-label="Clear selection"]').exists()).toBe(true);
    });

    it('does not show clear button when no value', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ value: null }) },
        });

        expect(wrapper.find('button[aria-label="Clear selection"]').exists()).toBe(false);
    });

    it('emits null when clear is clicked', async () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        await wrapper.find('button[aria-label="Clear selection"]').trigger('click');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0]).toEqual({
            key: 'test_combo',
            value: null,
        });
    });

    it('shows errors from setting.errors', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ errors: ['Country is required'] }) },
        });

        expect(wrapper.text()).toContain('Country is required');
    });

    it('description has correct id for accessibility', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting() },
        });

        const desc = wrapper.find('#test_combo-description');
        expect(desc.exists()).toBe(true);
        expect(desc.text()).toBe('Select your country');
    });

    it('omits description when not provided', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ description: null }) },
        });

        expect(wrapper.find('#test_combo-description').exists()).toBe(false);
    });

    it('identifies remote mode when search_url is set', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ search_url: '/api/search' }) },
        });

        expect(wrapper.vm.isRemote).toBe(true);
    });

    it('identifies local mode when search_url is null', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ search_url: null }) },
        });

        expect(wrapper.vm.isRemote).toBe(false);
    });

    it('uses remoteOptions for filteredOptions in remote mode', () => {
        const wrapper = mount(ComboboxComponent, {
            props: { setting: createSetting({ search_url: '/api/search', options: [] }) },
        });

        // Initially empty
        expect(wrapper.vm.filteredOptions).toHaveLength(0);

        // Simulate remote results
        wrapper.vm.remoteOptions = [
            { value: 'UTC', title: 'UTC', description: null },
        ];

        expect(wrapper.vm.filteredOptions).toHaveLength(1);
        expect(wrapper.vm.filteredOptions[0].value).toBe('UTC');
    });
});
