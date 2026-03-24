import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import Enum from '../../resources/js/components/Enum.vue';

describe('Enum Component', () => {
  const createOptions = () => [
    { value: 'option1', label: 'Option 1', description: 'First option' },
    { value: 'option2', label: 'Option 2', description: 'Second option' },
    { value: 'option3', label: 'Option 3', description: 'Third option' }
  ];

  const createSetting = (overrides = {}) => ({
    key: 'test_enum',
    title: 'Test Enum',
    description: 'Test description',
    type: 'enum',
    value: { value: 'option1', label: 'Option 1', description: 'First option' },
    options: createOptions(),
    is_editable: true,
    errors: null,
    ...overrides
  });

  it('mounts successfully with required props', () => {
    const setting = createSetting();
    const wrapper = mount(Enum, {
      props: { setting }
    });

    expect(wrapper.exists()).toBe(true);
    expect(wrapper.vm.setting).toEqual(setting);
  });

  it('initializes with correct selected value', () => {
    const setting = createSetting();
    const wrapper = mount(Enum, {
      props: { setting }
    });

    // Check that the component has the correct initial value
    expect(wrapper.vm.selected).toBeDefined();
    expect(wrapper.vm.selected.value).toBe('option1');
  });


  it('respects disabled prop', () => {
    const setting = createSetting();
    const wrapper = mount(Enum, {
      props: {
        setting,
        disabled: true
      }
    });

    const button = wrapper.find('button');
    expect(button.attributes('disabled')).toBeDefined();
  });

  it('respects editable property', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(Enum, {
      props: { setting }
    });

    const button = wrapper.find('button');
    expect(button.attributes('disabled')).toBeDefined();
  });

  it('handles empty options gracefully', () => {
    const setting = createSetting({
      options: [],
      value: null
    });
    const wrapper = mount(Enum, {
      props: { setting }
    });

    expect(wrapper.exists()).toBe(true);
  });

  it('handles value as string (not object)', () => {
    const setting = createSetting({
      value: 'option2'
    });
    const wrapper = mount(Enum, {
      props: { setting }
    });

    // Component should handle string value
    expect(wrapper.vm.selected).toBeDefined();
    expect(wrapper.vm.selected.value).toBe('option2');
  });

  it('updates when setting.value changes', async () => {
    const setting = createSetting({
      value: { value: 'option1', label: 'Option 1', description: 'First option' }
    });
    const wrapper = mount(Enum, {
      props: { setting }
    });

    expect(wrapper.vm.selected.value).toBe('option1');

    // Update the prop
    await wrapper.setProps({
      setting: {
        ...setting,
        value: { value: 'option3', label: 'Option 3', description: 'Third option' }
      }
    });

    expect(wrapper.vm.selected.value).toBe('option3');
  });

  it('revalidates selection when options change', async () => {
    const setting = createSetting();
    const wrapper = mount(Enum, {
      props: { setting }
    });

    // Change options to a different set
    const newOptions = [
      { value: 'new1', label: 'New 1', description: 'New first' },
      { value: 'new2', label: 'New 2', description: 'New second' }
    ];

    await wrapper.setProps({
      setting: {
        ...setting,
        options: newOptions
      }
    });

    // Should reset to null since old selection is no longer valid in new options
    expect(wrapper.vm.selected).toBeNull();
  });

  it('emits update event with correct data structure', async () => {
    const setting = createSetting();
    const wrapper = mount(Enum, {
      props: { setting }
    });

    // Directly call the input handler with a value
    wrapper.vm.onInput('option2');

    expect(wrapper.emitted('update')).toBeTruthy();
    const emitted = wrapper.emitted('update')[0][0];
    expect(emitted.key).toBe('test_enum');
    expect(emitted.value).toBe('option2');
  });

  it('receives errors prop correctly', () => {
    const setting = createSetting({
      errors: ['Selection is required']
    });
    const wrapper = mount(Enum, {
      props: { setting }
    });

    // Verify component received errors
    expect(wrapper.vm.setting.errors).toEqual(['Selection is required']);
  });
});

