import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import Color from '../../resources/js/components/Color.vue';

describe('Color Component', () => {
    const createSetting = (overrides = {}) => ({
        key: 'test_color',
        title: 'Brand Color',
        description: 'Pick a brand color',
        type: 'color',
        value: '#4f46e5',
        is_editable: true,
        is_sensitive: false,
        errors: null,
        palette: null,
        allow_alpha: false,
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('label').text()).toBe('Brand Color');
        expect(wrapper.text()).toContain('Pick a brand color');
    });

    it('renders swatch and text input in free mode', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('input[type="color"]').exists()).toBe(true);
        expect(wrapper.find('input[type="text"]').exists()).toBe(true);
    });

    it('displays current value in text input', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ value: '#ff0000' }) },
        });

        expect(wrapper.find('input[type="text"]').element.value).toBe('#ff0000');
    });

    it('emits update when text input changes', async () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input[type="text"]');
        await input.setValue('#00ff00');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0]).toEqual([
            { key: 'test_color', value: '#00ff00' },
        ]);
    });

    it('emits update when color picker changes', async () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting() },
        });

        const picker = wrapper.find('input[type="color"]');
        await picker.setValue('#aabbcc');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0]).toEqual([
            { key: 'test_color', value: '#aabbcc' },
        ]);
    });

    it('renders palette buttons when palette is set', () => {
        const setting = createSetting({
            palette: ['#ff0000', '#00ff00', '#0000ff'],
        });
        const wrapper = mount(Color, {
            props: { setting },
        });

        const buttons = wrapper.findAll('button');
        expect(buttons).toHaveLength(3);
        expect(wrapper.find('input[type="color"]').exists()).toBe(false);
    });

    it('marks selected palette color with aria-pressed', () => {
        const setting = createSetting({
            value: '#ff0000',
            palette: ['#ff0000', '#00ff00', '#0000ff'],
        });
        const wrapper = mount(Color, {
            props: { setting },
        });

        const buttons = wrapper.findAll('button');
        expect(buttons[0].attributes('aria-pressed')).toBe('true');
        expect(buttons[1].attributes('aria-pressed')).toBe('false');
    });

    it('emits update when palette color is clicked', async () => {
        const setting = createSetting({
            value: '#ff0000',
            palette: ['#ff0000', '#00ff00', '#0000ff'],
        });
        const wrapper = mount(Color, {
            props: { setting },
        });

        await wrapper.findAll('button')[1].trigger('click');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0]).toEqual([
            { key: 'test_color', value: '#00ff00' },
        ]);
    });

    it('disables inputs when not editable', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        expect(wrapper.find('input[type="text"]').attributes('disabled')).toBeDefined();
        expect(wrapper.find('input[type="color"]').attributes('disabled')).toBeDefined();
    });

    it('disables palette buttons when not editable', () => {
        const setting = createSetting({
            is_editable: false,
            palette: ['#ff0000', '#00ff00'],
        });
        const wrapper = mount(Color, {
            props: { setting },
        });

        wrapper.findAll('button').forEach((btn) => {
            expect(btn.attributes('disabled')).toBeDefined();
        });
    });

    it('disables inputs when disabled prop is true', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting(), disabled: true },
        });

        expect(wrapper.find('input[type="text"]').attributes('disabled')).toBeDefined();
    });

    it('shows errors from setting.errors', () => {
        const setting = createSetting({
            errors: ['Color must be a valid hex value'],
        });
        const wrapper = mount(Color, {
            props: { setting },
        });

        expect(wrapper.text()).toContain('Color must be a valid hex value');
    });

    it('updates when setting.value changes', async () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ value: '#000000' }) },
        });

        expect(wrapper.find('input[type="text"]').element.value).toBe('#000000');

        await wrapper.setProps({
            setting: createSetting({ value: '#ffffff' }),
        });

        expect(wrapper.find('input[type="text"]').element.value).toBe('#ffffff');
    });

    it('description element has correct id for accessibility', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting() },
        });

        const desc = wrapper.find('#test_color-description');
        expect(desc.exists()).toBe(true);
        expect(desc.text()).toBe('Pick a brand color');
    });

    it('omits description element when no description', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ description: null }) },
        });

        expect(wrapper.find('#test_color-description').exists()).toBe(false);
    });

    it('sets maxlength based on allow_alpha', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: true }) },
        });

        expect(wrapper.find('input[type="text"]').attributes('maxlength')).toBe('9');
    });

    it('sets maxlength to 7 when alpha not allowed', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: false }) },
        });

        expect(wrapper.find('input[type="text"]').attributes('maxlength')).toBe('7');
    });

    // Alpha / opacity tests

    it('does not show opacity slider when allow_alpha is false', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: false }) },
        });

        expect(wrapper.find('input[type="range"]').exists()).toBe(false);
    });

    it('shows opacity slider when allow_alpha is true', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: true }) },
        });

        expect(wrapper.find('input[type="range"]').exists()).toBe(true);
    });

    it('displays opacity percentage', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: true, value: '#ff000080' }) },
        });

        // #80 = 128/255 ≈ 50%
        expect(wrapper.text()).toContain('50%');
    });

    it('defaults opacity to 100% when no alpha in value', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: true, value: '#ff0000' }) },
        });

        expect(wrapper.text()).toContain('100%');
    });

    it('emits composite hex+alpha when opacity changes', async () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: true, value: '#ff0000' }) },
        });

        const slider = wrapper.find('input[type="range"]');
        await slider.setValue('50');

        const emitted = wrapper.emitted('update');
        expect(emitted).toBeTruthy();
        const lastValue = emitted[emitted.length - 1][0].value;
        expect(lastValue).toBe('#ff000080');
    });

    it('sends only #rrggbb when allow_alpha is false', async () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: false }) },
        });

        const picker = wrapper.find('input[type="color"]');
        await picker.setValue('#aabbcc');

        const emitted = wrapper.emitted('update');
        expect(emitted).toBeTruthy();
        expect(emitted[0][0].value).toBe('#aabbcc');
        expect(emitted[0][0].value).toHaveLength(7);
    });

    it('swatch reflects current composite color with opacity', () => {
        const wrapper = mount(Color, {
            props: { setting: createSetting({ allow_alpha: true, value: '#ff000080' }) },
        });

        // The text input should show the full composite value
        expect(wrapper.find('input[type="text"]').element.value).toBe('#ff000080');
    });

    // Palette + alpha combination tests

    it('shows opacity slider in palette mode when allow_alpha is true', () => {
        const wrapper = mount(Color, {
            props: {
                setting: createSetting({
                    allow_alpha: true,
                    palette: ['#ff0000', '#00ff00', '#0000ff'],
                }),
            },
        });

        expect(wrapper.findAll('button')).toHaveLength(3);
        expect(wrapper.find('input[type="range"]').exists()).toBe(true);
    });

    it('does not show opacity slider in palette mode when allow_alpha is false', () => {
        const wrapper = mount(Color, {
            props: {
                setting: createSetting({
                    allow_alpha: false,
                    palette: ['#ff0000', '#00ff00'],
                }),
            },
        });

        expect(wrapper.findAll('button')).toHaveLength(2);
        expect(wrapper.find('input[type="range"]').exists()).toBe(false);
    });

    it('emits composite value with alpha from palette mode opacity slider', async () => {
        const wrapper = mount(Color, {
            props: {
                setting: createSetting({
                    value: '#ff0000',
                    allow_alpha: true,
                    palette: ['#ff0000', '#00ff00', '#0000ff'],
                }),
            },
        });

        // Change opacity to 50% — should emit with current palette color + alpha
        const slider = wrapper.find('input[type="range"]');
        await slider.setValue('50');

        const emitted = wrapper.emitted('update');
        const lastValue = emitted[emitted.length - 1][0].value;
        expect(lastValue).toBe('#ff000080');
    });

    it('palette click resets opacity to 100% for plain hex colors', async () => {
        const wrapper = mount(Color, {
            props: {
                setting: createSetting({
                    value: '#ff000080',
                    allow_alpha: true,
                    palette: ['#ff0000', '#00ff00'],
                }),
            },
        });

        // Opacity starts at ~50%
        expect(wrapper.text()).toContain('50%');

        // Click second palette color (plain hex, no alpha)
        await wrapper.findAll('button')[1].trigger('click');

        // Opacity resets to 100%
        expect(wrapper.text()).toContain('100%');

        const emitted = wrapper.emitted('update');
        const lastValue = emitted[emitted.length - 1][0].value;
        expect(lastValue).toBe('#00ff00ff');
    });
});
