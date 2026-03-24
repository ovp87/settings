import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import Image from '../../resources/js/components/Image.vue';

// Stub Cropper.js v2 — the crop workflow is tested via interaction, not the library itself.
vi.mock('cropperjs', () => {
    const FakeCropper = vi.fn().mockImplementation(() => ({
        getCropperSelection: vi.fn(() => ({
            aspectRatio: NaN,
            $toCanvas: vi.fn(() => Promise.resolve({
                toBlob: vi.fn((cb) => cb(new Blob(['img'], { type: 'image/jpeg' }))),
            })),
        })),
        getCropperCanvas: vi.fn(() => null),
        getCropperImage: vi.fn(() => null),
        destroy: vi.fn(),
    }));
    return { default: FakeCropper };
});

describe('Image Component', () => {
    const createSetting = (overrides = {}) => ({
        key: 'test_image',
        title: 'Test Image',
        description: 'Upload an image',
        type: 'image',
        value: null,
        is_editable: true,
        is_sensitive: false,
        errors: null,
        accept: ['image/jpeg', 'image/png'],
        max_size: 5 * 1024 * 1024,
        min_width: null,
        max_width: null,
        min_height: null,
        max_height: null,
        aspect_ratio: null,
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('label').text()).toBe('Test Image');
        expect(wrapper.text()).toContain('Upload an image');
    });

    it('shows dropzone when no image is set and editable', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        expect(wrapper.text()).toContain('Click or drop an image');
    });

    it('shows "No image set" when not editable and no image', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        expect(wrapper.text()).toContain('No image set');
        expect(wrapper.text()).not.toContain('Click or drop');
    });

    it('shows image preview when value contains a stored file', () => {
        const setting = createSetting({
            value: [{ path: 'uploads/logo.png', url: '/storage/uploads/logo.png' }],
        });
        const wrapper = mount(Image, {
            props: { setting },
        });

        const img = wrapper.find('img');
        expect(img.exists()).toBe(true);
        expect(img.attributes('src')).toBe('/storage/uploads/logo.png');
        expect(img.attributes('alt')).toBe('Test Image');
    });

    it('falls back to urls.default when url is absent', () => {
        const setting = createSetting({
            value: [{ path: 'uploads/logo.png', urls: { default: '/cdn/logo.png' } }],
        });
        const wrapper = mount(Image, {
            props: { setting },
        });

        expect(wrapper.find('img').attributes('src')).toBe('/cdn/logo.png');
    });

    it('shows change and remove buttons over the preview when editable', () => {
        const setting = createSetting({
            value: [{ path: 'uploads/logo.png', url: '/storage/logo.png' }],
        });
        const wrapper = mount(Image, {
            props: { setting },
        });

        const buttons = wrapper.findAll('button');
        const changeBtn = buttons.find((b) => b.attributes('aria-label') === 'Change image');
        const removeBtn = buttons.find((b) => b.attributes('aria-label') === 'Remove image');

        expect(changeBtn).toBeDefined();
        expect(removeBtn).toBeDefined();
    });

    it('hides overlay buttons when disabled', () => {
        const setting = createSetting({
            value: [{ path: 'uploads/logo.png', url: '/storage/logo.png' }],
        });
        const wrapper = mount(Image, {
            props: { setting, disabled: true },
        });

        const changeBtn = wrapper.findAll('button').find((b) => b.attributes('aria-label') === 'Change image');
        expect(changeBtn).toBeUndefined();
    });

    it('hides overlay buttons when not editable', () => {
        const setting = createSetting({
            value: [{ path: 'uploads/logo.png', url: '/storage/logo.png' }],
            is_editable: false,
        });
        const wrapper = mount(Image, {
            props: { setting },
        });

        const changeBtn = wrapper.findAll('button').find((b) => b.attributes('aria-label') === 'Change image');
        expect(changeBtn).toBeUndefined();
    });

    it('emits update with empty array when remove is clicked', async () => {
        const setting = createSetting({
            value: [{ path: 'uploads/logo.png', url: '/storage/logo.png' }],
        });
        const wrapper = mount(Image, {
            props: { setting },
        });

        const removeBtn = wrapper.findAll('button').find((b) => b.attributes('aria-label') === 'Remove image');
        await removeBtn.trigger('click');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0]).toEqual([
            { key: 'test_image', value: [] },
        ]);
    });

    it('shows client-side validation for disallowed MIME type', async () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input[type="file"]');

        // Simulate selecting a PDF file
        const pdfFile = new File(['data'], 'doc.pdf', { type: 'application/pdf' });
        Object.defineProperty(input.element, 'files', { value: [pdfFile] });
        await input.trigger('change');

        expect(wrapper.text()).toContain('not allowed');
    });

    it('shows client-side validation for oversized file', async () => {
        const setting = createSetting({ max_size: 1024 }); // 1KB
        const wrapper = mount(Image, {
            props: { setting },
        });

        const input = wrapper.find('input[type="file"]');

        // Create a file larger than 1KB
        const bigFile = new File([new ArrayBuffer(2048)], 'big.jpg', { type: 'image/jpeg' });
        Object.defineProperty(input.element, 'files', { value: [bigFile] });
        await input.trigger('change');

        expect(wrapper.text()).toContain('too large');
    });

    it('sets accept attribute on file input from setting', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input[type="file"]');
        expect(input.attributes('accept')).toBe('image/jpeg,image/png');
    });

    it('shows aspect ratio hint in dropzone when set', () => {
        const setting = createSetting({ aspect_ratio: 1.7778 });
        const wrapper = mount(Image, {
            props: { setting },
        });

        expect(wrapper.text()).toContain('Aspect ratio');
    });

    it('does not show aspect ratio hint when not set', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        expect(wrapper.text()).not.toContain('Aspect ratio');
    });

    it('shows errors from setting.errors', () => {
        const setting = createSetting({
            errors: ['Image width is too small'],
        });
        const wrapper = mount(Image, {
            props: { setting },
        });

        expect(wrapper.text()).toContain('Image width is too small');
    });

    it('updates preview when setting.value changes', async () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        // Initially no image
        expect(wrapper.find('img').exists()).toBe(false);

        // Update prop to include image
        await wrapper.setProps({
            setting: createSetting({
                value: [{ path: 'uploads/new.png', url: '/storage/new.png' }],
            }),
        });

        const img = wrapper.find('img');
        expect(img.exists()).toBe(true);
        expect(img.attributes('src')).toBe('/storage/new.png');
    });

    it('hidden file input is not visible', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input[type="file"]');
        expect(input.classes()).toContain('hidden');
    });

    it('description element has correct id for accessibility', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting() },
        });

        const desc = wrapper.find('#test_image-description');
        expect(desc.exists()).toBe(true);
        expect(desc.text()).toBe('Upload an image');
    });

    it('omits description element when no description', () => {
        const wrapper = mount(Image, {
            props: { setting: createSetting({ description: null }) },
        });

        const desc = wrapper.find('#test_image-description');
        expect(desc.exists()).toBe(false);
    });
});
