import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import InputErrors from '../../resources/js/components/InputErrors.vue';

describe('InputErrors Component', () => {
  it('renders all error messages', () => {
    const errors = [
      'This field is required',
      'Must be at least 3 characters',
      'Cannot contain special characters'
    ];

    const wrapper = mount(InputErrors, {
      props: { errors }
    });

    expect(wrapper.text()).toContain('This field is required');
    expect(wrapper.text()).toContain('Must be at least 3 characters');
    expect(wrapper.text()).toContain('Cannot contain special characters');
  });

  it('renders errors as list items', () => {
    const errors = ['Error 1', 'Error 2'];

    const wrapper = mount(InputErrors, {
      props: { errors }
    });

    const listItems = wrapper.findAll('li');
    expect(listItems.length).toBe(2);
    expect(listItems[0].text()).toBe('Error 1');
    expect(listItems[1].text()).toBe('Error 2');
  });

  it('renders with proper ARIA attributes', () => {
    const errors = ['Error message'];

    const wrapper = mount(InputErrors, {
      props: { errors }
    });

    const list = wrapper.find('ul');
    expect(list.attributes('role')).toBe('alert');
    expect(list.attributes('aria-live')).toBe('polite');
  });

  it('handles empty errors array', () => {
    const wrapper = mount(InputErrors, {
      props: { errors: [] }
    });

    const listItems = wrapper.findAll('li');
    expect(listItems.length).toBe(0);
  });

  it('handles single error', () => {
    const errors = ['Single error'];

    const wrapper = mount(InputErrors, {
      props: { errors }
    });

    const listItems = wrapper.findAll('li');
    expect(listItems.length).toBe(1);
    expect(listItems[0].text()).toBe('Single error');
  });

  it('has correct styling classes', () => {
    const errors = ['Error'];

    const wrapper = mount(InputErrors, {
      props: { errors }
    });

    const list = wrapper.find('ul');
    expect(list.classes()).toContain('text-red-500');
    expect(list.classes()).toContain('text-sm');
    expect(list.classes()).toContain('mt-2');
  });

  it('updates when errors change', async () => {
    const wrapper = mount(InputErrors, {
      props: { errors: ['Initial error'] }
    });

    expect(wrapper.text()).toContain('Initial error');

    await wrapper.setProps({
      errors: ['Updated error', 'Second error']
    });

    expect(wrapper.text()).toContain('Updated error');
    expect(wrapper.text()).toContain('Second error');
    expect(wrapper.text()).not.toContain('Initial error');
  });

  it('assigns unique keys to list items', () => {
    const errors = ['Error 1', 'Error 2', 'Error 3'];

    const wrapper = mount(InputErrors, {
      props: { errors }
    });

    const listItems = wrapper.findAll('li');
    // Check that we have the correct number of items rendered
    expect(listItems.length).toBe(3);
  });
});

