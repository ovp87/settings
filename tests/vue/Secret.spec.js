import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import Secret from '../../resources/js/components/Secret.vue';

describe('Secret Component', () => {
    const createSetting = (overrides = {}) => ({
        key: 'api_key',
        title: 'API Key',
        description: 'Your secret API key',
        type: 'secret',
        value: 'sk-test-123',
        is_editable: true,
        is_sensitive: true,
        errors: null,
        placeholder: 'sk-...',
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('label').text()).toBe('API Key');
        expect(wrapper.text()).toContain('Your secret API key');
    });

    it('renders a password input by default', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input');
        expect(input.attributes('type')).toBe('password');
    });

    it('displays the current value', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('input').element.value).toBe('sk-test-123');
    });

    it('toggles to text input when reveal button is clicked', async () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        const button = wrapper.find('button');
        expect(wrapper.find('input').attributes('type')).toBe('password');

        await button.trigger('click');
        expect(wrapper.find('input').attributes('type')).toBe('text');

        await button.trigger('click');
        expect(wrapper.find('input').attributes('type')).toBe('password');
    });

    it('reveal button has correct aria-label', async () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        const button = wrapper.find('button');
        expect(button.attributes('aria-label')).toBe('Show value');

        await button.trigger('click');
        expect(button.attributes('aria-label')).toBe('Hide value');
    });

    it('emits update on input', async () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input');
        await input.setValue('sk-new-key');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0]).toEqual([
            { key: 'api_key', value: 'sk-new-key' },
        ]);
    });

    it('shows placeholder text', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('input').attributes('placeholder')).toBe('sk-...');
    });

    it('disables input when not editable', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        expect(wrapper.find('input').attributes('disabled')).toBeDefined();
    });

    it('disables input when disabled prop is true', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting(), disabled: true },
        });

        expect(wrapper.find('input').attributes('disabled')).toBeDefined();
    });

    it('shows errors from setting.errors', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting({ errors: ['Key is required'] }) },
        });

        expect(wrapper.text()).toContain('Key is required');
    });

    it('updates when setting.value changes', async () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting({ value: 'old-key' }) },
        });

        expect(wrapper.find('input').element.value).toBe('old-key');

        await wrapper.setProps({
            setting: createSetting({ value: 'new-key' }),
        });

        expect(wrapper.find('input').element.value).toBe('new-key');
    });

    it('has autocomplete off', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('input').attributes('autocomplete')).toBe('off');
    });

    it('description element has correct id for accessibility', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting() },
        });

        const desc = wrapper.find('#api_key-description');
        expect(desc.exists()).toBe(true);
        expect(desc.text()).toBe('Your secret API key');
    });

    it('omits description element when no description', () => {
        const wrapper = mount(Secret, {
            props: { setting: createSetting({ description: null }) },
        });

        expect(wrapper.find('#api_key-description').exists()).toBe(false);
    });
});
