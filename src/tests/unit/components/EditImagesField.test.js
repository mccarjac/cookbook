// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-only OR AGPL-3.0-or-later

import { mount } from '@vue/test-utils';

vi.mock('@nextcloud/dialogs', () => ({}));

const { default: EditImagesField } =
    await import('cookbook/components/FormComponents/EditImagesField.vue');

window.t = (app, text) => text;

const mountField = (image, additionalImages) => {
    const wrapper = mount(EditImagesField, {
        props: {
            image,
            additionalImages,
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

describe('EditImagesField', () => {
    test('swaps the primary image', async () => {
        const wrapper = mountField('a', ['b', 'c']);
        await wrapper.findAll('.primary-button')[2].trigger('click');
        expect(sources(wrapper)).toEqual(['c', 'a', 'b']);
    });

    test('promotes the next image when the primary one is removed', async () => {
        const wrapper = mountField('a', ['b', 'c']);
        await wrapper.findAll('.remove-button')[0].trigger('click');
        expect(sources(wrapper)).toEqual(['b', 'c']);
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
