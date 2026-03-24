import { describe, it, expect, vi } from 'vitest';
import { useSettings } from '../../resources/js/useSettings.js';

// NOTE: Payload construction, file upload behaviour, and save/error flows are
// covered end-to-end by the PEST browser tests in tests/Browser/FileSettingTest.php.
// Only pure JS unit concerns live here.

const createInitialSettings = () => ({
  site_name: {
    key: 'site_name',
    title: 'Site Name',
    type: 'text',
    value: 'My Site',
    editable: true,
    default_value: 'Default Site',
  },
  maintenance_mode: {
    key: 'maintenance_mode',
    title: 'Maintenance Mode',
    type: 'boolean',
    value: false,
    editable: true,
    default_value: false,
  },
});

describe('useSettings — initialisation', () => {
  it('initialises with provided settings', () => {
    const initial = createInitialSettings();
    const { settings } = useSettings(initial);
    expect(settings.value).toEqual(initial);
  });

  it('falls back to empty object for missing or invalid initialSettings', () => {
    expect(useSettings().settings.value).toEqual({});
    expect(useSettings(null).settings.value).toEqual({});
    expect(useSettings([]).settings.value).toEqual({});
  });

  it('initialises loading/saved/error state', () => {
    const { errors, isLoading, isSaved } = useSettings(createInitialSettings());
    expect(errors.value).toEqual({});
    expect(isLoading.value).toBe(false);
    expect(isSaved.value).toBe(false);
  });
});

describe('useSettings — updateSetting', () => {
  it('updates a setting value', () => {
    const { settings, updateSetting } = useSettings(createInitialSettings());
    updateSetting('site_name', 'New Name');
    expect(settings.value.site_name.value).toBe('New Name');
  });

  it('creates a new object reference for reactivity', () => {
    const { settings, updateSetting } = useSettings(createInitialSettings());
    const before = settings.value.site_name;
    updateSetting('site_name', 'Updated');
    expect(settings.value.site_name).not.toBe(before);
  });

  it('ignores updates to unknown keys', () => {
    const { settings, updateSetting } = useSettings(createInitialSettings());
    updateSetting('non_existent', 'value');
    expect(settings.value.non_existent).toBeUndefined();
  });
});

describe('useSettings — resetSetting / resetAll', () => {
  it('resets a setting to its default value', () => {
    const { settings, updateSetting, resetSetting } = useSettings(createInitialSettings());
    updateSetting('site_name', 'Changed');
    resetSetting('site_name');
    expect(settings.value.site_name.value).toBe('Default Site');
  });

  it('leaves value unchanged when no defaultValue is defined', () => {
    const { settings, resetSetting } = useSettings({
      custom: { key: 'custom', type: 'text', value: 'v', editable: true },
    });
    resetSetting('custom');
    expect(settings.value.custom.value).toBe('v');
  });

  it('resets all settings', () => {
    const { settings, updateSetting, resetAll } = useSettings(createInitialSettings());
    updateSetting('site_name', 'Changed');
    updateSetting('maintenance_mode', true);
    resetAll();
    expect(settings.value.site_name.value).toBe('Default Site');
    expect(settings.value.maintenance_mode.value).toBe(false);
  });
});

describe('useSettings — save guard', () => {
  it('prevents concurrent saves', async () => {
    let resolveRequest;
    const mockClient = {
      post: () => new Promise((resolve) => {
        resolveRequest = resolve;
      }),
    };

    const { save, isLoading } = useSettings(createInitialSettings(), '/settings', mockClient);

    // Start first save (will hang until we resolve)
    const firstSave = save();
    expect(isLoading.value).toBe(true);

    // Second save should be rejected immediately
    const secondResult = await save();
    expect(secondResult.success).toBe(false);
    expect(secondResult.message).toBe('Save already in progress');

    // Resolve the first save
    resolveRequest({ data: { settings: createInitialSettings(), errors: {}, saved: true } });
    const firstResult = await firstSave;
    expect(firstResult.success).toBe(true);
    expect(isLoading.value).toBe(false);
  });
});

describe('useSettings — serialization', () => {
  it('unwraps combobox value objects to strings', async () => {
    let capturedPayload;
    const mockClient = {
      post: (_url, payload) => {
        capturedPayload = payload;
        return Promise.resolve({ data: { settings: {}, errors: {}, saved: true } });
      },
    };

    const initial = {
      timezone: {
        key: 'timezone',
        title: 'Timezone',
        type: 'combobox',
        value: { value: 'Europe/Oslo', title: 'Europe/Oslo', description: null },
        editable: true,
      },
    };

    const { save } = useSettings(initial, '/settings', mockClient);
    await save();

    expect(capturedPayload.timezone).toBe('Europe/Oslo');
  });

  it('unwraps enum value objects to strings', async () => {
    let capturedPayload;
    const mockClient = {
      post: (_url, payload) => {
        capturedPayload = payload;
        return Promise.resolve({ data: { settings: {}, errors: {}, saved: true } });
      },
    };

    const initial = {
      transport: {
        key: 'transport',
        title: 'Transport',
        type: 'enum',
        value: { value: 'plane', title: 'Airplane', description: 'Sky travel' },
        editable: true,
      },
    };

    const { save } = useSettings(initial, '/settings', mockClient);
    await save();

    expect(capturedPayload.transport).toBe('plane');
  });

  it('passes tags as plain array', async () => {
    let capturedPayload;
    const mockClient = {
      post: (_url, payload) => {
        capturedPayload = payload;
        return Promise.resolve({ data: { settings: {}, errors: {}, saved: true } });
      },
    };

    const initial = {
      labels: {
        key: 'labels',
        title: 'Labels',
        type: 'tags',
        value: ['bug', 'feature'],
        editable: true,
      },
    };

    const { save } = useSettings(initial, '/settings', mockClient);
    await save();

    expect(capturedPayload.labels).toEqual(['bug', 'feature']);
  });
});
