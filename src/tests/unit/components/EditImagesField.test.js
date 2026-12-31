// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-only OR AGPL-3.0-or-later

import { mount } from '@vue/test-utils';

vi.mock('@nextcloud/dialogs', () => ({}));

const { default: EditImagesField } =
    await import('cookbook/components/FormComponents/EditImagesField.vue');

window.t = (app, text) => text;

const mountField = (image, additionalImages, previewUrls = {}) => {
    const wrapper = mount(EditImagesField, {
        props: {
            image,
            additionalImages,
            previewUrls,
            'onUpdate:image': (v) => wrapper.setProps({ image: v }),
            'onUpdate:additionalImages': (v) =>
                wrapper.setProps({ additionalImages: v }),
        },
    });
    return wrapper;
};

const sources = (wrapper) => [
    wrapper.props('image'),
    ...wrapper.props('additionalImages'),
];

const rows = (wrapper) =>
    wrapper.findAll('input').map((input) => input.element.value);

const primaryRows = (wrapper) =>
    wrapper
        .findAll('.primary-button')
        .map((button) => button.attributes('aria-pressed') === 'true');

describe('EditImagesField', () => {
    test('changes the primary image without reordering the rows', async () => {
        const wrapper = mountField('a', ['b', 'c']);
        await wrapper.findAll('.primary-button')[2].trigger('click');
        expect(sources(wrapper)).toEqual(['c', 'a', 'b']);
        expect(rows(wrapper)).toEqual(['a', 'b', 'c']);
        expect(primaryRows(wrapper)).toEqual([false, false, true]);
    });

    test('keeps the primary image when a row above it is removed', async () => {
        const wrapper = mountField('a', ['b', 'c']);
        await wrapper.findAll('.primary-button')[1].trigger('click');
        await wrapper.findAll('.remove-button')[0].trigger('click');
        expect(sources(wrapper)).toEqual(['b', 'c']);
        expect(primaryRows(wrapper)).toEqual([true, false]);
    });

    test('promotes the first image when the primary one is removed', async () => {
        const wrapper = mountField('a', ['b', 'c']);
        await wrapper.findAll('.primary-button')[2].trigger('click');
        await wrapper.findAll('.remove-button')[2].trigger('click');
        expect(sources(wrapper)).toEqual(['a', 'b']);
        expect(primaryRows(wrapper)).toEqual([true, false]);
    });

    test('does not allow an empty primary image', async () => {
        const wrapper = mountField('a', ['']);
        await wrapper.findAll('.primary-button')[1].trigger('click');
        expect(sources(wrapper)).toEqual(['a', '']);
    });

    test('shows the primary image first when another recipe is loaded', async () => {
        const wrapper = mountField('a', ['b']);
        await wrapper.findAll('.primary-button')[1].trigger('click');
        await wrapper.setProps({ image: 'x', additionalImages: ['y'] });
        expect(rows(wrapper)).toEqual(['x', 'y']);
        expect(primaryRows(wrapper)).toEqual([true, false]);
    });

    test('shows previews for stored images only', async () => {
        const wrapper = mountField('a', ['b'], { b: '/preview-b' });
        const previews = wrapper.findAll('.preview');
        expect(previews[0].find('img').exists()).toBe(false);
        expect(previews[1].find('img').attributes('src')).toBe('/preview-b');
    });

    test('adds and edits an image without modifying the passed list', async () => {
        const original = ['b'];
        const wrapper = mountField('a', original);
        await wrapper.find('.add-button').trigger('click');
        await wrapper.findAll('input')[2].setValue('c');
        expect(sources(wrapper)).toEqual(['a', 'b', 'c']);
        expect(original).toEqual(['b']);
    });
});
