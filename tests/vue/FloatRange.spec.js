import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import FloatRange from '../../resources/js/components/FloatRange.vue';

describe('FloatRange Component', () => {
  const createSetting = (overrides = {}) => ({
    key: 'test_floatrange',
    title: 'Test Float Range',
    description: 'Test description',
    type: 'floatrange',
    value: 0.5,
    min: 0.0,
    max: 1.0,
    step: 0.1,
    min_label: 'Min',
    max_label: 'Max',
    is_editable: true,
    errors: null,
    ...overrides
  });

  it('renders correctly with basic props', () => {
    const setting = createSetting();
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('Test Float Range');
    expect(wrapper.text()).toContain('0.5'); // Current value
  });

  it('displays the correct initial value', () => {
    const setting = createSetting({ value: 0.75 });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(parseFloat(input.element.value)).toBe(0.75);
  });

  it('respects min, max, and step attributes', () => {
    const setting = createSetting({
      min: 0.2,
      max: 0.9,
      step: 0.05
    });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('min')).toBe('0.2');
    expect(input.attributes('max')).toBe('0.9');
    expect(input.attributes('step')).toBe('0.05');
  });

  it('emits update event on input', async () => {
    const setting = createSetting();
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    await input.setValue(0.7);

    expect(wrapper.emitted('update')).toBeTruthy();
    expect(wrapper.emitted('update')[0]).toEqual([{
      key: 'test_floatrange',
      value: 0.7
    }]);
  });

  it('ensures value is a float', async () => {
    const setting = createSetting();
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    await input.setValue('0.33');

    const emitted = wrapper.emitted('update')[0][0];
    expect(typeof emitted.value).toBe('number');
    expect(emitted.value).toBeCloseTo(0.33, 2);
  });

  it('shows min and max labels when provided', () => {
    const setting = createSetting({
      min_label: 'Transparent',
      max_label: 'Opaque'
    });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('Transparent');
    expect(wrapper.text()).toContain('Opaque');
  });

  it('disables input when editable is false', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('disabled')).toBeDefined();
  });

  it('disables input when disabled prop is true', () => {
    const setting = createSetting();
    const wrapper = mount(FloatRange, {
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
      errors: ['Value must be between 0 and 1']
    });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('Value must be between 0 and 1');
  });

  it('updates when setting.value changes', async () => {
    const setting = createSetting({ value: 0.3 });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    let input = wrapper.find('input[type="range"]');
    expect(parseFloat(input.element.value)).toBe(0.3);

    // Update the prop
    await wrapper.setProps({
      setting: { ...setting, value: 0.8 }
    });

    input = wrapper.find('input[type="range"]');
    expect(parseFloat(input.element.value)).toBe(0.8);
  });

  it('shows current value in title', () => {
    const setting = createSetting({ value: 0.42 });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    // The component shows value in the <output> element beside the label
    expect(wrapper.find('output').text()).toContain('0.42');
  });

  it('applies not-allowed cursor styles when not editable', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const container = wrapper.find('div');
    expect(container.classes()).toContain('cursor-not-allowed');
  });

  it('aria-describedby references the description element ID', () => {
    const setting = createSetting();
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('aria-describedby')).toBe('test_floatrange-description');

    const desc = wrapper.find('#test_floatrange-description');
    expect(desc.exists()).toBe(true);
    expect(desc.text()).toBe('Test description');
  });

  it('omits aria-describedby when no description is provided', () => {
    const setting = createSetting({ description: null });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('aria-describedby')).toBeUndefined();
  });

  it('handles edge case values gracefully', async () => {
    const setting = createSetting({ min: 0.1, max: 1.0, step: 0.1 });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    // Range inputs automatically constrain values to min/max
    // Test that component properly emits float values
    await input.setValue(0.456);

    const emitted = wrapper.emitted('update')[0][0];
    expect(typeof emitted.value).toBe('number');
    expect(emitted.value).toBeCloseTo(0.456, 3);
  });

  it('handles precision correctly with step', () => {
    const setting = createSetting({
      value: 0.5,
      step: 0.01
    });
    const wrapper = mount(FloatRange, {
      props: { setting }
    });

    const input = wrapper.find('input[type="range"]');
    expect(input.attributes('step')).toBe('0.01');
  });
});

