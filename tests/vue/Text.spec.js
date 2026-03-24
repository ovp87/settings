import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import Text from '../../resources/js/components/Text.vue';

describe('Text Component', () => {
  const createSetting = (overrides = {}) => ({
    key: 'test_text',
    title: 'Test Text',
    description: 'Test description',
    type: 'text',
    value: 'Initial value',
    is_editable: true,
    placeholder: 'Enter text',
    max_length: 100,
    errors: null,
    ...overrides
  });

  it('renders correctly with basic props', () => {
    const setting = createSetting();
    const wrapper = mount(Text, {
      props: { setting }
    });

    expect(wrapper.find('label').text()).toBe('Test Text');
    expect(wrapper.text()).toContain('Test description');
  });

  it('displays the correct initial value', () => {
    const setting = createSetting({ value: 'Test Value' });
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.element.value).toBe('Test Value');
  });

  it('emits update event on input', async () => {
    const setting = createSetting();
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    await input.setValue('New Value');

    expect(wrapper.emitted('update')).toBeTruthy();
    expect(wrapper.emitted('update')[0]).toEqual([{
      key: 'test_text',
      value: 'New Value'
    }]);
  });

  it('respects maxLength attribute', () => {
    const setting = createSetting({ max_length: 50 });
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.attributes('maxlength')).toBe('50');
  });

  it('shows placeholder text', () => {
    const setting = createSetting({ placeholder: 'Custom placeholder' });
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.attributes('placeholder')).toBe('Custom placeholder');
  });

  it('disables input when editable is false', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.attributes('disabled')).toBeDefined();
  });

  it('disables input when disabled prop is true', () => {
    const setting = createSetting();
    const wrapper = mount(Text, {
      props: {
        setting,
        disabled: true
      }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.attributes('disabled')).toBeDefined();
  });

  it('shows errors when present', () => {
    const setting = createSetting({
      errors: ['This field is required', 'Must be at least 3 characters']
    });
    const wrapper = mount(Text, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('This field is required');
    expect(wrapper.text()).toContain('Must be at least 3 characters');
  });

  it('updates when setting.value changes', async () => {
    const setting = createSetting({ value: 'Initial' });
    const wrapper = mount(Text, {
      props: { setting }
    });

    let input = wrapper.find('input[type="text"]');
    expect(input.element.value).toBe('Initial');

    // Update the prop
    await wrapper.setProps({
      setting: { ...setting, value: 'Updated' }
    });

    input = wrapper.find('input[type="text"]');
    expect(input.element.value).toBe('Updated');
  });

  it('has proper ARIA attributes', () => {
    const setting = createSetting();
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.attributes('id')).toBe('test_text');
    expect(input.attributes('name')).toBe('test_text');
  });

  it('aria-describedby references the description element ID', () => {
    const setting = createSetting();
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.attributes('aria-describedby')).toBe('test_text-description');

    const desc = wrapper.find('#test_text-description');
    expect(desc.exists()).toBe(true);
    expect(desc.text()).toBe('Test description');
  });

  it('omits aria-describedby when no description is provided', () => {
    const setting = createSetting({ description: null });
    const wrapper = mount(Text, {
      props: { setting }
    });

    const input = wrapper.find('input[type="text"]');
    expect(input.attributes('aria-describedby')).toBeUndefined();
  });

  it('applies not-allowed cursor styles when not editable', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(Text, {
      props: { setting }
    });

    const container = wrapper.find('div');
    expect(container.classes()).toContain('cursor-not-allowed');
  });
});

