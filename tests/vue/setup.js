// Global test setup for Vue component tests
import { config } from '@vue/test-utils';

// Stub transitions to prevent animation issues in tests
config.global.stubs = {
  transition: false,
  'transition-group': false
};

// Global mocks for window/document if needed
global.ResizeObserver = class ResizeObserver {
  observe() {}
  unobserve() {}
  disconnect() {}
};

