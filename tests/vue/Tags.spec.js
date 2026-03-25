import { describe, it, expect, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import TagsComponent from '../../resources/js/components/Tags.vue';

describe('Tags Component', () => {
    const createSuggestions = () => [
        { value: 'bug', title: 'Bug', description: 'Something is broken' },
        { value: 'feature', title: 'Feature', description: 'New functionality' },
        { value: 'docs', title: 'Documentation', description: 'Docs improvements' },
        { value: 'security', title: 'Security', description: 'Security related' },
    ];

    const createSetting = (overrides = {}) => ({
        key: 'test_tags',
        title: 'Allowed Domains',
        description: 'Domains for CORS',
        type: 'tags',
        value: ['example.com', 'test.org'],
        is_editable: true,
        is_sensitive: false,
        errors: null,
        placeholder: 'Add a domain...',
        min_tags: null,
        max_tags: null,
        suggestions: [],
        allow_custom: true,
        ...overrides,
    });

    it('renders title and description', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.find('label').text()).toBe('Allowed Domains');
        expect(wrapper.text()).toContain('Domains for CORS');
    });

    it('mounts successfully', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.exists()).toBe(true);
    });

    it('displays existing tags', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting() },
        });

        const tagSpans = wrapper.findAll('span.inline-flex');
        expect(tagSpans).toHaveLength(2);
        expect(tagSpans[0].text()).toContain('example.com');
        expect(tagSpans[1].text()).toContain('test.org');
    });

    it('displays no tags when value is empty', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [] }) },
        });

        const tagSpans = wrapper.findAll('span.inline-flex');
        expect(tagSpans).toHaveLength(0);
    });

    it('adds a tag on Enter', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [] }) },
        });

        const input = wrapper.find('input');
        await input.setValue('new-tag');
        await input.trigger('keydown', { key: 'Enter' });

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0]).toEqual({
            key: 'test_tags',
            value: ['new-tag'],
        });
    });

    it('adds a tag on comma', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [] }) },
        });

        const input = wrapper.find('input');
        await input.setValue('tag-via-comma');
        await input.trigger('keydown', { key: ',' });

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toContain('tag-via-comma');
    });

    it('adds a tag on blur', async () => {
        vi.useFakeTimers();
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [] }) },
        });

        const input = wrapper.find('input');
        await input.setValue('blur-tag');
        await input.trigger('blur');
        vi.advanceTimersByTime(200);

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toContain('blur-tag');
        vi.useRealTimers();
    });

    it('does not add duplicate tags', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: ['existing'] }) },
        });

        const input = wrapper.find('input');
        await input.setValue('existing');
        await input.trigger('keydown', { key: 'Enter' });

        expect(wrapper.emitted('update')).toBeFalsy();
    });

    it('does not add empty tags', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [] }) },
        });

        const input = wrapper.find('input');
        await input.setValue('   ');
        await input.trigger('keydown', { key: 'Enter' });

        expect(wrapper.emitted('update')).toBeFalsy();
    });

    it('removes a tag when X is clicked', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting() },
        });

        const removeButtons = wrapper.findAll('button[aria-label]');
        expect(removeButtons.length).toBeGreaterThan(0);

        await removeButtons[0].trigger('click');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toEqual(['test.org']);
    });

    it('removes last tag on Backspace when input is empty', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting() },
        });

        const input = wrapper.find('input');
        await input.setValue('');
        await input.trigger('keydown', { key: 'Backspace' });

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toEqual(['example.com']);
    });

    it('shows remove buttons only when editable', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        expect(wrapper.findAll('button[aria-label]')).toHaveLength(0);
    });

    it('disables input when not editable', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ is_editable: false }) },
        });

        const input = wrapper.find('input');
        expect(input.exists()).toBe(true);
        expect(input.element.disabled).toBe(true);
    });

    it('shows count hint with min and max', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ min_tags: 1, max_tags: 5 }) },
        });

        expect(wrapper.text()).toContain('1–5 tags');
    });

    it('hides input when max reached', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: ['a', 'b'], max_tags: 2 }) },
        });

        expect(wrapper.find('input').exists()).toBe(false);
    });

    it('shows errors from setting.errors', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ errors: ['Too many tags'] }) },
        });

        expect(wrapper.text()).toContain('Too many tags');
    });

    it('description has correct id for accessibility', () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting() },
        });

        const desc = wrapper.find('#test_tags-description');
        expect(desc.exists()).toBe(true);
        expect(desc.text()).toBe('Domains for CORS');
    });

    it('updates when setting.value changes externally', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting() },
        });

        expect(wrapper.vm.tags).toEqual(['example.com', 'test.org']);

        await wrapper.setProps({
            setting: createSetting({ value: ['new.com'] }),
        });

        expect(wrapper.vm.tags).toEqual(['new.com']);
    });

    // --- Suggestions ---

    it('shows dropdown on focus when suggestions exist', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [], suggestions: createSuggestions() }) },
        });

        expect(wrapper.find('ul').exists()).toBe(false);

        await wrapper.find('input').trigger('focus');

        expect(wrapper.find('ul').exists()).toBe(true);
    });

    it('does not show dropdown without suggestions', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [] }) },
        });

        await wrapper.find('input').trigger('focus');

        expect(wrapper.find('ul').exists()).toBe(false);
    });

    it('filters suggestions by query', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [], suggestions: createSuggestions() }) },
        });

        await wrapper.find('input').trigger('focus');
        await wrapper.find('input').setValue('bug');
        await wrapper.find('input').trigger('input');

        // The suggestion list (excluding the "create" option)
        const items = wrapper.findAll('ul li:not(.border-t)');
        expect(items.length).toBe(1);
        expect(items[0].text()).toContain('Bug');
    });

    it('hides already-selected suggestions', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: ['bug'], suggestions: createSuggestions() }) },
        });

        await wrapper.find('input').trigger('focus');

        const items = wrapper.findAll('ul li');
        const texts = items.map(li => li.text());
        expect(texts.join(' ')).not.toContain('Bug');
    });

    it('adds tag when clicking a suggestion', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [], suggestions: createSuggestions() }) },
        });

        await wrapper.find('input').trigger('focus');

        const firstItem = wrapper.find('ul li');
        await firstItem.trigger('mousedown');

        expect(wrapper.emitted('update')).toBeTruthy();
        expect(wrapper.emitted('update')[0][0].value).toContain('bug');
    });

    it('shows create option for custom value with suggestions', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [], suggestions: createSuggestions(), allow_custom: true }) },
        });

        await wrapper.find('input').trigger('focus');
        await wrapper.find('input').setValue('my-custom');
        await wrapper.find('input').trigger('input');

        // Should show create option (italic text)
        const createItem = wrapper.find('ul li.border-t');
        expect(createItem.exists()).toBe(true);
        expect(createItem.text()).toContain('my-custom');
    });

    it('does not show create option when allow_custom is false', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [], suggestions: createSuggestions(), allow_custom: false }) },
        });

        await wrapper.find('input').trigger('focus');
        await wrapper.find('input').setValue('my-custom');
        await wrapper.find('input').trigger('input');

        const createItem = wrapper.find('ul li.border-t');
        expect(createItem.exists()).toBe(false);
    });

    it('does not allow Enter to create custom when allow_custom is false', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [], suggestions: createSuggestions(), allow_custom: false }) },
        });

        await wrapper.find('input').setValue('custom-tag');
        await wrapper.find('input').trigger('keydown', { key: 'Enter' });

        expect(wrapper.emitted('update')).toBeFalsy();
    });

    it('filters suggestions by description', async () => {
        const wrapper = mount(TagsComponent, {
            props: { setting: createSetting({ value: [], suggestions: createSuggestions() }) },
        });

        await wrapper.find('input').trigger('focus');
        await wrapper.find('input').setValue('broken');
        await wrapper.find('input').trigger('input');

        const items = wrapper.findAll('ul li:not(.border-t)');
        expect(items.length).toBe(1);
        expect(items[0].text()).toContain('Bug');
    });
});
