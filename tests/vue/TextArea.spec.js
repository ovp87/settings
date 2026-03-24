import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import TextArea from '../../resources/js/components/TextArea.vue';

describe('TextArea Component', () => {
  const createSetting = (overrides = {}) => ({
    key: 'test_textarea',
    title: 'Test TextArea',
    description: 'Test description',
    type: 'textarea',
    value: 'Initial content',
    is_editable: true,
    placeholder: 'Enter text',
    rows: 5,
    max_length: 500,
    errors: null,
    ...overrides
  });

  it('renders correctly with basic props', () => {
    const setting = createSetting();
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    expect(wrapper.find('label').text()).toBe('Test TextArea');
    expect(wrapper.text()).toContain('Test description');
  });

  it('displays the correct initial value', () => {
    const setting = createSetting({ value: 'Multi-line\nContent' });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const textarea = wrapper.find('textarea');
    expect(textarea.element.value).toBe('Multi-line\nContent');
  });

  it('emits update event on input', async () => {
    const setting = createSetting();
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const textarea = wrapper.find('textarea');
    await textarea.setValue('New multi-line\nContent');

    expect(wrapper.emitted('update')).toBeTruthy();
    expect(wrapper.emitted('update')[0]).toEqual([{
      key: 'test_textarea',
      value: 'New multi-line\nContent'
    }]);
  });

  it('respects rows attribute', () => {
    const setting = createSetting({ rows: 10 });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const textarea = wrapper.find('textarea');
    expect(textarea.attributes('rows')).toBe('10');
  });

  it('respects maxLength attribute', () => {
    const setting = createSetting({ max_length: 250 });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const textarea = wrapper.find('textarea');
    expect(textarea.attributes('maxlength')).toBe('250');
  });

  it('shows placeholder text', () => {
    const setting = createSetting({ placeholder: 'Custom placeholder' });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const textarea = wrapper.find('textarea');
    expect(textarea.attributes('placeholder')).toBe('Custom placeholder');
  });

  it('disables textarea when editable is false', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const textarea = wrapper.find('textarea');
    expect(textarea.attributes('disabled')).toBeDefined();
  });

  it('disables textarea when disabled prop is true', () => {
    const setting = createSetting();
    const wrapper = mount(TextArea, {
      props: {
        setting,
        disabled: true
      }
    });

    const textarea = wrapper.find('textarea');
    expect(textarea.attributes('disabled')).toBeDefined();
  });

  it('shows errors when present', () => {
    const setting = createSetting({
      errors: ['Content is too short']
    });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    expect(wrapper.text()).toContain('Content is too short');
  });

  it('updates when setting.value changes', async () => {
    const setting = createSetting({ value: 'Initial' });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    let textarea = wrapper.find('textarea');
    expect(textarea.element.value).toBe('Initial');

    // Update the prop
    await wrapper.setProps({
      setting: { ...setting, value: 'Updated content' }
    });

    textarea = wrapper.find('textarea');
    expect(textarea.element.value).toBe('Updated content');
  });

  it('has proper ARIA attributes', () => {
    const setting = createSetting();
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const textarea = wrapper.find('textarea');
    expect(textarea.attributes('id')).toBe('test_textarea');
    expect(textarea.attributes('name')).toBe('test_textarea');
  });

  it('applies not-allowed cursor styles when not editable', () => {
    const setting = createSetting({ is_editable: false });
    const wrapper = mount(TextArea, {
      props: { setting }
    });

    const container = wrapper.find('div');
    expect(container.classes()).toContain('cursor-not-allowed');
  });
});

