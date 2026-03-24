import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import IntRange from '../../resources/js/components/IntRange.vue';

describe('IntRange Component', () => {
  const createSetting = (overrides = {}) => ({
    key: 'test_intrange',
    title: 'Test Int Range',
    description: 'Test description',
    type: 'intrange',
    value: 50,
    min: 0,
    max: 100,
    min_label: 'Min',
    max_label: 'Max',
    is_editable: true,
    errors: null,
    ...overrides
  });

  it('renders correctly with basic props', () => {
    const setting = createSetting();
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('Test Int Range');
    expect(wrapper.text()).toContain('50'); // Current value
  });

  it('displays the correct initial value', () => {
    const setting = createSetting({ value: 75 });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.element.value).toBe('75');
  });

  it('respects min and max attributes', () => {
    const setting = createSetting({ min: 10, max: 90 });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('min')).toBe('10');
    expect(input.attributes('max')).toBe('90');
  });

  it('emits update event on input', async () => {
    const setting = createSetting();
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    await input.setValue(75);

    expect(wrapper.emitted('update')).toBeTruthy();
    expect(wrapper.emitted('update')[0]).toEqual([{
      key: 'test_intrange',
      value: 75
    }]);
  });

  it('ensures value is an integer', async () => {
    const setting = createSetting();
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    // Simulating a non-integer value
    await input.setValue('75.5');

    const emitted = wrapper.emitted('update')[0][0];
    expect(Number.isInteger(emitted.value)).toBe(true);
  });

  it('shows min and max labels when provided', () => {
    const setting = createSetting({
      min_label: 'Low',
      max_label: 'High'
    });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('Low');
    expect(wrapper.text()).toContain('High');
  });

  it('disables input when editable is false', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('disabled')).toBeDefined();
  });

  it('disables input when disabled prop is true', () => {
    const setting = createSetting();
    const wrapper = mount(IntRange, {
      props: {
        setting,
        disabled: true
      }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('disabled')).toBeDefined();
  });

  it('shows errors when present', () => {
    const setting = createSetting({
      errors: ['Value must be at least 10']
    });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('Value must be at least 10');
  });

  it('updates when setting.value changes', async () => {
    const setting = createSetting({ value: 30 });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    let input = wrapper.find('input[type="range"]');
    expect(input.element.value).toBe('30');

    // Update the prop
    await wrapper.setProps({
      setting: { ...setting, value: 70 }
    });

    input = wrapper.find('input[type="range"]');
    expect(input.element.value).toBe('70');
  });

  it('shows current value in title', () => {
    const setting = createSetting({ value: 42 });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    // The component shows value in the <output> element beside the label
    expect(wrapper.find('output').text()).toContain('42');
  });

  it('applies not-allowed cursor styles when not editable', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const container = wrapper.find('div');
    expect(container.classes()).toContain('cursor-not-allowed');
  });

  it('aria-describedby references the description element ID', () => {
    const setting = createSetting();
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('aria-describedby')).toBe('test_intrange-description');

    const desc = wrapper.find('#test_intrange-description');
    expect(desc.exists()).toBe(true);
    expect(desc.text()).toBe('Test description');
  });

  it('omits aria-describedby when no description is provided', () => {
    const setting = createSetting({ description: null });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('aria-describedby')).toBeUndefined();
  });

  it('handles edge case values gracefully', async () => {
    const setting = createSetting({ min: 10, max: 100 });
    const wrapper = mount(IntRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    // Range inputs automatically constrain values to min/max
    // Test that component properly emits integer values
    await input.setValue(50.7); // Float value should be converted to int

    const emitted = wrapper.emitted('update')[0][0];
    expect(Number.isInteger(emitted.value)).toBe(true);
    expect(emitted.value).toBe(50); // Should be rounded/truncated to integer
  });
});

