import { describe, it, expect, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import Settings from '../../resources/js/components/Settings.vue';
import MockAdapter from 'axios-mock-adapter';
import axios from 'axios';

// Mock axios globally for the component
global.window = { axios };

describe('Settings Component', () => {
  let mockAxios;

  beforeEach(() => {
    mockAxios = new MockAdapter(axios);
  });

  const createInitialSettings = () => ({
    site_name: {
      key: 'site_name',
      title: 'Site Name',
      type: 'text',
      value: 'My Site',
      editable: true,
      errors: null
    },
    maintenance_mode: {
      key: 'maintenance_mode',
      title: 'Maintenance Mode',
      type: 'boolean',
      value: false,
      editable: true,
      errors: null
    }
  });

  it('renders with initial settings', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Site Name');
    expect(wrapper.text()).toContain('Maintenance Mode');
  });

  it('initializes with correct props', () => {
    const initialSettings = createInitialSettings();
    const wrapper = mount(Settings, {
      props: {
        initialSettings,
        endpoint: '/custom-endpoint',
        saveButtonText: 'Save Changes',
        showSaveButton: true
      }
    });

    expect(wrapper.props('initialSettings')).toEqual(initialSettings);
    expect(wrapper.props('endpoint')).toBe('/custom-endpoint');
    expect(wrapper.props('saveButtonText')).toBe('Save Changes');
    expect(wrapper.props('showSaveButton')).toBe(true);
  });

  it('exposes settings state via defineExpose', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      }
    });

    expect(wrapper.vm.settings).toBeDefined();
    expect(wrapper.vm.errors).toBeDefined();
    expect(wrapper.vm.isLoading).toBeDefined();
    expect(wrapper.vm.isSaved).toBeDefined();
  });

  it('exposes methods via defineExpose', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      }
    });

    expect(wrapper.vm.updateSetting).toBeDefined();
    expect(wrapper.vm.save).toBeDefined();
    expect(typeof wrapper.vm.updateSetting).toBe('function');
    expect(typeof wrapper.vm.save).toBe('function');
  });

  it('updates setting via exposed method', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      }
    });

    wrapper.vm.updateSetting('site_name', 'New Site Name');

    expect(wrapper.vm.settings.site_name.value).toBe('New Site Name');
  });

  it('emits update event when updateSetting is called internally', async () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      }
    });

    // Call the internal method directly
    wrapper.vm.onSettingUpdate({ key: 'site_name', value: 'Updated Name' });

    expect(wrapper.emitted('update')).toBeTruthy();
    expect(wrapper.emitted('update')[0]).toEqual([{
      key: 'site_name',
      value: 'Updated Name'
    }]);
  });

  it('saves successfully and emits saved event', async () => {
    const initialSettings = createInitialSettings();
    mockAxios.onPost('/settings').reply(200, {
      saved: true,
      settings: initialSettings
    });

    const wrapper = mount(Settings, {
      props: {
        initialSettings,
        endpoint: '/settings'
      }
    });

    // Call save method directly
    await wrapper.vm.save();

    expect(wrapper.emitted('saved')).toBeTruthy();
    expect(wrapper.emitted('saved')[0][0].success).toBe(true);
  });

  it('handles save errors and emits error event', async () => {
    mockAxios.onPost('/settings').reply(422, {
      saved: false,
      errors: {
        site_name: ['Required field']
      }
    });

    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      }
    });

    await wrapper.vm.save();

    expect(wrapper.emitted('error')).toBeTruthy();
    expect(wrapper.emitted('error')[0][0].success).toBe(false);
  });

  it('shows error message for unknown setting type', () => {
    const settingsWithUnknown = {
      custom: {
        key: 'custom',
        title: 'Custom',
        type: 'unknown_type',
        value: 'value',
        editable: true,
        errors: null
      }
    };

    const wrapper = mount(Settings, {
      props: {
        initialSettings: settingsWithUnknown,
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Unknown setting type: unknown_type');
  });

  it('allows custom slot for unknown types', () => {
    const settingsWithUnknown = {
      custom: {
        key: 'custom',
        title: 'Custom',
        type: 'custom_type',
        value: 'value',
        editable: true,
        errors: null
      }
    };

    const wrapper = mount(Settings, {
      props: {
        initialSettings: settingsWithUnknown,
        endpoint: '/settings'
      },
      slots: {
        'unknown-type': '<div class="custom-error">Custom error message</div>'
      }
    });

    expect(wrapper.find('.custom-error').exists()).toBe(true);
    expect(wrapper.text()).toContain('Custom error message');
  });

  it('allows custom actions slot', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      },
      slots: {
        actions: '<button class="custom-save">Custom Save Button</button>'
      }
    });

    expect(wrapper.find('.custom-save').exists()).toBe(true);
    expect(wrapper.text()).toContain('Custom Save Button');
  });

  it('handles empty settings object', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {},
        endpoint: '/settings'
      }
    });

    expect(wrapper.exists()).toBe(true);
  });

  it('uses custom endpoint for save', async () => {
    let capturedUrl;
    mockAxios.onPost('/custom-endpoint').reply((config) => {
      capturedUrl = config.url;
      return [200, { saved: true, settings: createInitialSettings() }];
    });

    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/custom-endpoint'
      }
    });

    await wrapper.vm.save();

    expect(capturedUrl).toBe('/custom-endpoint');
  });

  it('manages loading state during save', async () => {
    mockAxios.onPost('/settings').reply(() => {
      return new Promise(resolve => {
        setTimeout(() => resolve([200, { saved: true, settings: createInitialSettings() }]), 50);
      });
    });

    const wrapper = mount(Settings, {
      props: {
        initialSettings: createInitialSettings(),
        endpoint: '/settings'
      }
    });

    expect(wrapper.vm.isLoading).toBe(false);
    const savePromise = wrapper.vm.save();
    expect(wrapper.vm.isLoading).toBe(true);

    await savePromise;
    expect(wrapper.vm.isLoading).toBe(false);
  });
});

