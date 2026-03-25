import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import MultiSelect from '../../resources/js/components/MultiSelect.vue';

describe('MultiSelect Component', () => {
    const createSetting = (overrides = {}) => ({
        key: 'test_multi',
        title: 'Notification Channels',
        description: 'Choose how to be notified',
        type: 'multi_select',
        value: ['email'],
        is_editable: true,
        is_sensitive: false,
        errors: null,
        options: [
            { value: 'email', title: 'Email', description: 'Notify via email' },
            { value: 'sms', title: 'SMS', description: 'Notify via text' },
            { value: 'push', title: 'Push', description: 'Push notification' },
        ],
        min_selections: null,
        max_selections: null,
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting() },
        });

        expect(wrapper.text()).toContain('Notification Channels');
        expect(wrapper.text()).toContain('Choose how to be notified');
    });

    it('renders all options as checkboxes', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting() },
        });

        const checkboxes = wrapper.findAll('input[type="checkbox"]');
        expect(checkboxes).toHaveLength(3);
    });

    it('renders option titles and descriptions', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting() },
        });

        expect(wrapper.text()).toContain('Email');
        expect(wrapper.text()).toContain('Notify via email');
        expect(wrapper.text()).toContain('SMS');
        expect(wrapper.text()).toContain('Push');
    });

    it('checks the selected options', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ value: ['email', 'push'] }) },
        });

        const checkboxes = wrapper.findAll('input[type="checkbox"]');
        expect(checkboxes[0].element.checked).toBe(true);  // email
        expect(checkboxes[1].element.checked).toBe(false); // sms
        expect(checkboxes[2].element.checked).toBe(true);  // push
    });

    it('emits update when checkbox is toggled on', async () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ value: ['email'] }) },
        });

        const smsCheckbox = wrapper.findAll('input[type="checkbox"]')[1];
        await smsCheckbox.trigger('change');

        expect(wrapper.emitted('update')).toBeTruthy();
        const emittedValue = wrapper.emitted('update')[0][0].value;
        expect(emittedValue).toContain('email');
        expect(emittedValue).toContain('sms');
    });

    it('emits update when checkbox is toggled off', async () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ value: ['email', 'sms'] }) },
        });

        const emailCheckbox = wrapper.findAll('input[type="checkbox"]')[0];
        await emailCheckbox.trigger('change');

        expect(wrapper.emitted('update')).toBeTruthy();
        const emittedValue = wrapper.emitted('update')[0][0].value;
        expect(emittedValue).toEqual(['sms']);
    });

    it('shows selection count hint', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ min_selections: 1, max_selections: 2, value: ['email'] }) },
        });

        expect(wrapper.text()).toContain('1–2');
        expect(wrapper.text()).toContain('1 selected');
    });

    it('shows "at least" hint when only min is set', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ min_selections: 2, max_selections: null }) },
        });

        expect(wrapper.text()).toContain('at least 2');
    });

    it('shows "up to" hint when only max is set', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ min_selections: null, max_selections: 3 }) },
        });

        expect(wrapper.text()).toContain('up to 3');
    });

    it('disables unchecked options when max reached', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ value: ['email', 'sms'], max_selections: 2 }) },
        });

        const pushCheckbox = wrapper.findAll('input[type="checkbox"]')[2];
        expect(pushCheckbox.attributes('disabled')).toBeDefined();
    });

    it('keeps checked options enabled when max reached', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ value: ['email', 'sms'], max_selections: 2 }) },
        });

        const emailCheckbox = wrapper.findAll('input[type="checkbox"]')[0];
        expect(emailCheckbox.attributes('disabled')).toBeUndefined();
    });

    it('disables all when not editable', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        wrapper.findAll('input[type="checkbox"]').forEach((cb) => {
            expect(cb.attributes('disabled')).toBeDefined();
        });
    });

    it('disables all when disabled prop is true', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting(), disabled: true },
        });

        wrapper.findAll('input[type="checkbox"]').forEach((cb) => {
            expect(cb.attributes('disabled')).toBeDefined();
        });
    });

    it('shows errors from setting.errors', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ errors: ['Select at least one'] }) },
        });

        expect(wrapper.text()).toContain('Select at least one');
    });

    it('updates when setting.value changes', async () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ value: ['email'] }) },
        });

        expect(wrapper.findAll('input[type="checkbox"]')[0].element.checked).toBe(true);
        expect(wrapper.findAll('input[type="checkbox"]')[1].element.checked).toBe(false);

        await wrapper.setProps({
            setting: createSetting({ value: ['sms'] }),
        });

        expect(wrapper.findAll('input[type="checkbox"]')[0].element.checked).toBe(false);
        expect(wrapper.findAll('input[type="checkbox"]')[1].element.checked).toBe(true);
    });

    it('highlights selected options with border style', () => {
        const wrapper = mount(MultiSelect, {
            props: { setting: createSetting({ value: ['email'] }) },
        });

        const labels = wrapper.findAll('label.flex');
        expect(labels[0].classes()).toContain('border-[var(--settings-accent-600)]');
        expect(labels[1].classes()).not.toContain('border-[var(--settings-accent-600)]');
    });
});
