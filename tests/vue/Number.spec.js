import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import NumberComponent from '../../resources/js/components/Number.vue';

describe('Number Component', () => {
    const createSetting = (overrides = {}) => ({
        key: 'test_number',
        title: 'Price',
        description: 'Enter a price',
        type: 'number',
        value: 49.99,
        is_editable: true,
        is_sensitive: false,
        errors: null,
        min: null,
        max: null,
        step: null,
        placeholder: '0.00',
        prefix: null,
        suffix: null,
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('label').text()).toBe('Price');
        expect(wrapper.text()).toContain('Enter a price');
    });

    it('renders a number input', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input[type="number"]');
        expect(input.exists()).toBe(true);
    });

    it('displays the current value', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ value: 42 }) },
        });

        expect(wrapper.find('input[type="number"]').element.value).toBe('42');
    });

    it('emits update on input', async () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input[type="number"]');
        await input.setValue('100');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0]).toEqual([
            { key: 'test_number', value: 100 },
        ]);
    });

    it('emits null for empty input', async () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input[type="number"]');
        await input.setValue('');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toBeNull();
    });

    it('shows placeholder text', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ placeholder: '0.00' }) },
        });

        expect(wrapper.find('input').attributes('placeholder')).toBe('0.00');
    });

    it('sets min, max, and step attributes', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ min: 0, max: 100, step: 0.5 }) },
        });

        const input = wrapper.find('input[type="number"]');
        expect(input.attributes('min')).toBe('0');
        expect(input.attributes('max')).toBe('100');
        expect(input.attributes('step')).toBe('0.5');
    });

    it('uses step="any" when no step is set', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ step: null }) },
        });

        expect(wrapper.find('input').attributes('step')).toBe('any');
    });

    it('renders prefix', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ prefix: '$' }) },
        });

        expect(wrapper.text()).toContain('$');
    });

    it('renders suffix', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ suffix: 'kg' }) },
        });

        expect(wrapper.text()).toContain('kg');
    });

    it('does not render prefix/suffix when null', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ prefix: null, suffix: null }) },
        });

        const spans = wrapper.findAll('span');
        // Only spans should be from other elements, not prefix/suffix
        spans.forEach((span) => {
            expect(span.classes()).not.toContain('text-gray-500');
        });
    });

    it('disables input when not editable', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        expect(wrapper.find('input').attributes('disabled')).toBeDefined();
    });

    it('disables input when disabled prop is true', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting(), disabled: true },
        });

        expect(wrapper.find('input').attributes('disabled')).toBeDefined();
    });

    it('shows errors from setting.errors', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ errors: ['Must be at least 0'] }) },
        });

        expect(wrapper.text()).toContain('Must be at least 0');
    });

    it('updates when setting.value changes', async () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ value: 10 }) },
        });

        expect(wrapper.find('input').element.value).toBe('10');

        await wrapper.setProps({
            setting: createSetting({ value: 20 }),
        });

        expect(wrapper.find('input').element.value).toBe('20');
    });

    it('description element has correct id for accessibility', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting() },
        });

        const desc = wrapper.find('#test_number-description');
        expect(desc.exists()).toBe(true);
        expect(desc.text()).toBe('Enter a price');
    });

    it('omits description element when no description', () => {
        const wrapper = mount(NumberComponent, {
            props: { setting: createSetting({ description: null }) },
        });

        expect(wrapper.find('#test_number-description').exists()).toBe(false);
    });
});
