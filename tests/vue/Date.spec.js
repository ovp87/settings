import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import DateComponent from '../../resources/js/components/Date.vue';

describe('Date Component', () => {
    const createSetting = (overrides = {}) => ({
        key: 'test_date',
        title: 'Launch Date',
        description: 'When to launch',
        type: 'date',
        value: '2026-01-15',
        is_editable: true,
        is_sensitive: false,
        errors: null,
        include_time: false,
        min: null,
        max: null,
        placeholder: null,
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('label').text()).toBe('Launch Date');
        expect(wrapper.text()).toContain('When to launch');
    });

    it('renders a date input by default', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('input').attributes('type')).toBe('date');
    });

    it('renders a datetime-local input when include_time is true', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ include_time: true }) },
        });

        expect(wrapper.find('input').attributes('type')).toBe('datetime-local');
    });

    it('displays the current value', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ value: '2026-06-15' }) },
        });

        expect(wrapper.find('input').element.value).toBe('2026-06-15');
    });

    it('emits update on input', async () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input');
        await input.setValue('2026-06-15');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0]).toEqual([
            { key: 'test_date', value: '2026-06-15' },
        ]);
    });

    it('emits null for empty input', async () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input');
        await input.setValue('');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toBeNull();
    });

    it('sets min and max attributes', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ min: '2026-01-01', max: '2026-12-31' }) },
        });

        const input = wrapper.find('input');
        expect(input.attributes('min')).toBe('2026-01-01');
        expect(input.attributes('max')).toBe('2026-12-31');
    });

    it('shows clear button when value is set', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ value: '2026-01-15' }) },
        });

        expect(wrapper.find('button').exists()).toBe(true);
    });

    it('does not show clear button when value is null', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ value: null }) },
        });

        expect(wrapper.find('button').exists()).toBe(false);
    });

    it('clears value when clear button is clicked', async () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ value: '2026-01-15' }) },
        });

        await wrapper.find('button').trigger('click');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toBeNull();
    });

    it('does not show clear button when not editable', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ value: '2026-01-15', is_editable: false }) },
        });

        expect(wrapper.find('button').exists()).toBe(false);
    });

    it('disables input when not editable', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        expect(wrapper.find('input').attributes('disabled')).toBeDefined();
    });

    it('disables input when disabled prop is true', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting(), disabled: true },
        });

        expect(wrapper.find('input').attributes('disabled')).toBeDefined();
    });

    it('shows errors from setting.errors', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ errors: ['Date is required'] }) },
        });

        expect(wrapper.text()).toContain('Date is required');
    });

    it('updates when setting.value changes', async () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ value: '2026-01-01' }) },
        });

        expect(wrapper.find('input').element.value).toBe('2026-01-01');

        await wrapper.setProps({
            setting: createSetting({ value: '2026-12-31' }),
        });

        expect(wrapper.find('input').element.value).toBe('2026-12-31');
    });

    it('description element has correct id for accessibility', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting() },
        });

        const desc = wrapper.find('#test_date-description');
        expect(desc.exists()).toBe(true);
        expect(desc.text()).toBe('When to launch');
    });

    it('omits description element when no description', () => {
        const wrapper = mount(DateComponent, {
            props: { setting: createSetting({ description: null }) },
        });

        expect(wrapper.find('#test_date-description').exists()).toBe(false);
    });
});
