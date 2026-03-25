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

  it('hides a setting when its visibleWhen condition is not met', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          toggle: { key: 'toggle', title: 'Toggle', type: 'boolean', value: false, editable: true, errors: null },
          bio: { key: 'bio', title: 'Bio', type: 'text', value: '', editable: true, errors: null, condition: { key: 'toggle', operator: 'truthy', value: true } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Toggle');
    expect(wrapper.text()).not.toContain('Bio');
  });

  it('shows a setting when its visibleWhen condition is met', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          toggle: { key: 'toggle', title: 'Toggle', type: 'boolean', value: true, editable: true, errors: null },
          bio: { key: 'bio', title: 'Bio', type: 'text', value: '', editable: true, errors: null, condition: { key: 'toggle', operator: 'truthy', value: true } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Toggle');
    expect(wrapper.text()).toContain('Bio');
  });

  it('evaluates visibleWhen against enum object value (unwraps .value)', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          transport: { key: 'transport', title: 'Transport', type: 'enum', value: { value: 'plane', title: 'Airplane' }, editable: true, errors: null },
          flight: { key: 'flight', title: 'Flight Number', type: 'text', value: '', editable: true, errors: null, condition: { key: 'transport', operator: 'equals', value: 'plane' } },
          worm: { key: 'worm', title: 'Worm Name', type: 'text', value: '', editable: true, errors: null, condition: { key: 'transport', operator: 'equals', value: 'dune' } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Flight Number');
    expect(wrapper.text()).not.toContain('Worm Name');
  });

  it('evaluates visibleWhen "in" operator against enum object value', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          transport: { key: 'transport', title: 'Transport', type: 'enum', value: { value: 'spacecraft', title: 'Space Shuttle' }, editable: true, errors: null },
          booking: { key: 'booking', title: 'Booking Ref', type: 'text', value: '', editable: true, errors: null, condition: { key: 'transport', operator: 'in', value: ['plane', 'spacecraft'] } },
          sand: { key: 'sand', title: 'Sand Type', type: 'text', value: '', editable: true, errors: null, condition: { key: 'transport', operator: 'in', value: ['dune'] } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Booking Ref');
    expect(wrapper.text()).not.toContain('Sand Type');
  });

  it('renders grouped settings from layout', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          name: { key: 'name', title: 'Name', type: 'text', value: '', editable: true, errors: null },
          dark: { key: 'dark', title: 'Dark Mode', type: 'boolean', value: false, editable: true, errors: null },
        },
        layout: [
          { type: 'group', id: 'profile', title: 'Profile', description: 'Your info', collapsible: false, collapsed: false, children: [
            { type: 'setting', key: 'name' },
          ]},
          { type: 'setting', key: 'dark' },
        ],
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Profile');
    expect(wrapper.text()).toContain('Your info');
    expect(wrapper.text()).toContain('Name');
    expect(wrapper.text()).toContain('Dark Mode');
  });

  it('hides group when all children are conditionally hidden', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          toggle: { key: 'toggle', title: 'Toggle', type: 'boolean', value: false, editable: true, errors: null },
          child: { key: 'child', title: 'Child', type: 'text', value: '', editable: true, errors: null, condition: { key: 'toggle', operator: 'truthy', value: true } },
        },
        layout: [
          { type: 'setting', key: 'toggle' },
          { type: 'group', id: 'grp', title: 'Conditional Group', description: null, collapsible: false, collapsed: false, children: [
            { type: 'setting', key: 'child' },
          ]},
        ],
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).not.toContain('Conditional Group');
  });

  it('evaluates contains operator for array-valued settings', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          channels: { key: 'channels', title: 'Channels', type: 'multi_select', value: ['email', 'slack'], editable: true, errors: null },
          webhook: { key: 'webhook', title: 'Webhook URL', type: 'text', value: '', editable: true, errors: null, condition: { key: 'channels', operator: 'contains', value: 'slack' } },
          sms_number: { key: 'sms_number', title: 'SMS Number', type: 'text', value: '', editable: true, errors: null, condition: { key: 'channels', operator: 'contains', value: 'sms' } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Webhook URL');
    expect(wrapper.text()).not.toContain('SMS Number');
  });

  it('evaluates not_contains operator for array-valued settings', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          tags: { key: 'tags', title: 'Tags', type: 'tags', value: ['bug'], editable: true, errors: null },
          notice: { key: 'notice', title: 'No bugs!', type: 'text', value: '', editable: true, errors: null, condition: { key: 'tags', operator: 'not_contains', value: 'bug' } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).not.toContain('No bugs!');
  });

  it('truthy treats empty array as falsy', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          tags: { key: 'tags', title: 'Tags', type: 'tags', value: [], editable: true, errors: null },
          child: { key: 'child', title: 'Has Tags', type: 'text', value: '', editable: true, errors: null, condition: { key: 'tags', operator: 'truthy', value: true } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).not.toContain('Has Tags');
  });

  it('truthy treats non-empty array as truthy', () => {
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          tags: { key: 'tags', title: 'Tags', type: 'tags', value: ['a'], editable: true, errors: null },
          child: { key: 'child', title: 'Has Tags', type: 'text', value: '', editable: true, errors: null, condition: { key: 'tags', operator: 'truthy', value: true } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Has Tags');
  });

  it('does not unwrap arrays as enum objects', () => {
    // Regression: the unwrap logic should not treat arrays (MultiSelect/Tags values) as enum objects
    const wrapper = mount(Settings, {
      props: {
        initialSettings: {
          channels: { key: 'channels', title: 'Channels', type: 'multi_select', value: ['email', 'slack'], editable: true, errors: null },
          child: { key: 'child', title: 'Child', type: 'text', value: '', editable: true, errors: null, condition: { key: 'channels', operator: 'contains', value: 'email' } },
        },
        endpoint: '/settings'
      }
    });

    expect(wrapper.text()).toContain('Child');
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

