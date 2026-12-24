// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-only OR AGPL-3.0-or-later

import { mount } from '@vue/test-utils';
import { createTestingPinia } from '@pinia/testing';
import { useLegacyStore } from 'cookbook/store';

const { default: RecipeImages } =
    await import('cookbook/components/RecipeView/RecipeImages.vue');

window.t = (app, text) => text;

const mountImages = (additionalImageUrls) => {
    const pinia = createTestingPinia({ createSpy: vi.fn });
    useLegacyStore(pinia).recipe = {
        image: 'a',
        imageUrl: '/a',
        additionalImageUrls,
    };
    return mount(RecipeImages, { global: { plugins: [pinia] } });
};

describe('RecipeImages', () => {
    test('shows a single image without navigation', () => {
        const wrapper = mountImages([]);
        expect(wrapper.findAll('img')).toHaveLength(1);
        expect(wrapper.find('.navigation').exists()).toBe(false);
        expect(wrapper.find('.counter').exists()).toBe(false);
    });

    test('shows the primary image first and follows the scroll position', async () => {
        const wrapper = mountImages(['/b', null, '/c']);
        expect(
            wrapper.findAll('img').map((img) => img.attributes('src')),
        ).toEqual(['/a', '/b', '/c']);
        expect(wrapper.find('.previous').exists()).toBe(false);

        const slides = wrapper.find('.slides');
        Object.defineProperty(slides.element, 'clientWidth', { value: 100 });
        slides.element.scrollLeft = 200;
        await slides.trigger('scroll');

        expect(wrapper.find('.counter').text()).toBe('3 / 3');
        expect(wrapper.find('.next').exists()).toBe(false);
        expect(wrapper.find('.previous').exists()).toBe(true);
    });
});
