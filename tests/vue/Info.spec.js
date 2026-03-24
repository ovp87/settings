import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import Info from '../../resources/js/components/Info.vue';

describe('Info Component', () => {
  const createSetting = (overrides = {}) => ({
    key: 'notice',
    title: 'Notice',
    description: 'Some helpful context.',
    type: 'info',
    is_editable: false,
    is_sensitive: false,
    ...overrides,
  });

  it('renders the title', () => {
    const wrapper = mount(Info, { props: { setting: createSetting() } });
    expect(wrapper.find('h3').text()).toBe('Notice');
  });

  it('renders the description when present', () => {
    const wrapper = mount(Info, { props: { setting: createSetting() } });
    expect(wrapper.find('p').text()).toBe('Some helpful context.');
  });

  it('does not render a paragraph when description is null', () => {
    const wrapper = mount(Info, {
      props: { setting: createSetting({ description: null }) },
    });
    expect(wrapper.find('p').exists()).toBe(false);
  });

  it('does not render any input elements', () => {
    const wrapper = mount(Info, { props: { setting: createSetting() } });
    expect(wrapper.find('input').exists()).toBe(false);
    expect(wrapper.find('textarea').exists()).toBe(false);
    expect(wrapper.find('select').exists()).toBe(false);
    expect(wrapper.find('button').exists()).toBe(false);
  });

  it('does not emit update:setting', async () => {
    const wrapper = mount(Info, { props: { setting: createSetting() } });
    await wrapper.trigger('click');
    expect(wrapper.emitted('update:setting')).toBeUndefined();
  });
});
