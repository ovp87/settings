import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import Boolean from '../../resources/js/components/Boolean.vue';

describe('Boolean Component', () => {
  const createSetting = (overrides = {}) => ({
    key: 'test_boolean',
    title: 'Test Boolean',
    description: 'Test description',
    type: 'boolean',
    value: false,
    is_editable: true,
    errors: null,
    ...overrides
  });

  it('renders correctly with basic props', () => {
    const setting = createSetting();
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    expect(wrapper.find('label').text()).toBe('Test Boolean');
    expect(wrapper.text()).toContain('Test description');
  });

  it('displays the correct initial checked state', () => {
    const setting = createSetting({ value: true });
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    const checkbox = wrapper.find('input[type="checkbox"]');
    expect(checkbox.element.checked).toBe(true);
  });

  it('emits update event when toggled', async () => {
    const setting = createSetting();
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    const checkbox = wrapper.find('input[type="checkbox"]');
    await checkbox.setValue(true);

    expect(wrapper.emitted('update')).toBeTruthy();
    expect(wrapper.emitted('update')[0]).toEqual([{
      key: 'test_boolean',
      value: true
    }]);
  });

  it('disables input when editable is false', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    const checkbox = wrapper.find('input[type="checkbox"]');
    expect(checkbox.attributes('disabled')).toBeDefined();
    expect(checkbox.attributes('aria-disabled')).toBe('true');
  });

  it('disables input when disabled prop is true', () => {
    const setting = createSetting();
    const wrapper = mount(Boolean, {
      props: {
        setting,
        disabled: true
      }
    });

    const checkbox = wrapper.find('input[type="checkbox"]');
    expect(checkbox.attributes('disabled')).toBeDefined();
  });

  it('shows errors when present', () => {
    const setting = createSetting({
      errors: ['This field is required']
    });
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('This field is required');
  });

  it('updates when setting.value changes', async () => {
    const setting = createSetting({ value: false });
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    let checkbox = wrapper.find('input[type="checkbox"]');
    expect(checkbox.element.checked).toBe(false);

    // Update the prop
    await wrapper.setProps({
      setting: { ...setting, value: true }
    });

    checkbox = wrapper.find('input[type="checkbox"]');
    expect(checkbox.element.checked).toBe(true);
  });

  it('applies not-allowed cursor styles when not editable', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    const container = wrapper.find('div');
    expect(container.classes()).toContain('cursor-not-allowed');
  });

  it('aria-describedby references the description element ID', () => {
    const setting = createSetting();
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    const checkbox = wrapper.find('input[type="checkbox"]');
    expect(checkbox.attributes('aria-describedby')).toBe('test_boolean-description');

    const desc = wrapper.find('#test_boolean-description');
    expect(desc.exists()).toBe(true);
    expect(desc.text()).toBe('Test description');
  });

  it('omits aria-describedby when no description is provided', () => {
    const setting = createSetting({ description: null });
    const wrapper = mount(Boolean, {
      props: { setting }
    });

    const checkbox = wrapper.find('input[type="checkbox"]');
    expect(checkbox.attributes('aria-describedby')).toBeUndefined();
  });
});

