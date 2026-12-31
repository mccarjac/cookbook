<!--
SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors

SPDX-License-Identifier: AGPL-3.0-only OR AGPL-3.0-or-later
-->

<template>
    <div
        v-if="legacyStore.recipe.image"
        class="recipe-images"
        :class="{
            collapsed: collapsed,
            printable: legacyStore.recipe.printImage,
        }"
    >
        <div
            ref="slides"
            class="slides"
            :tabindex="hasMultipleImages ? 0 : undefined"
            @scroll.passive="updateCurrentIndex"
        >
            <div v-for="(url, idx) in imageUrls" :key="url" class="slide">
                <img
                    :alt="
                        hasMultipleImages
                            ? t(
                                  'cookbook',
                                  'Recipe image {number} of {total}',
                                  {
                                      number: idx + 1,
                                      total: imageUrls.length,
                                  },
                              )
                            : t('cookbook', 'Recipe image')
                    "
                    :src="url"
                    :loading="idx === 0 ? 'eager' : 'lazy'"
                    @click="toggleCollapsed()"
                />
            </div>
        </div>
        <template v-if="hasMultipleImages">
            <button
                v-if="currentIndex > 0"
                type="button"
                class="navigation previous"
                :aria-label="t('cookbook', 'Previous image')"
                @click="showImage(currentIndex - 1)"
            >
                <ChevronLeftIcon :size="28" />
            </button>
            <button
                v-if="currentIndex < imageUrls.length - 1"
                type="button"
                class="navigation next"
                :aria-label="t('cookbook', 'Next image')"
                @click="showImage(currentIndex + 1)"
            >
                <ChevronRightIcon :size="28" />
            </button>
            <span class="counter" aria-hidden="true">
                {{ currentIndex + 1 }} / {{ imageUrls.length }}
            </span>
        </template>
    </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';
import ChevronLeftIcon from 'icons/ChevronLeft.vue';
import ChevronRightIcon from 'icons/ChevronRight.vue';
import { useLegacyStore } from 'cookbook/store';

const t = window.t;
const legacyStore = useLegacyStore();

/**
 * @type {import('vue').Ref<boolean>}
 */
const collapsed = ref(true);
const slides = ref<HTMLElement | null>(null);
const currentIndex = ref(0);

/**
 * The URLs of all images of the recipe, starting with the primary image
 */
const imageUrls = computed<string[]>(() => [
    legacyStore.recipe.imageUrl,
    ...(legacyStore.recipe.additionalImageUrls ?? []).filter(
        (url: string | null) => url !== null,
    ),
]);
const hasMultipleImages = computed(() => imageUrls.value.length > 1);

const toggleCollapsed = () => {
    collapsed.value = !collapsed.value;
};

const updateCurrentIndex = () => {
    if (!slides.value) return;
    // The scroll offset is negative for right-to-left languages
    currentIndex.value = Math.round(
        Math.abs(slides.value.scrollLeft) / slides.value.clientWidth,
    );
};

const showImage = (idx: number) => {
    if (!slides.value) return;
    const isRtl = getComputedStyle(slides.value).direction === 'rtl';
    const offset = idx * slides.value.clientWidth;
    slides.value.scrollTo({ left: isRtl ? -offset : offset });
};
</script>

<script lang="ts">
export default {
    name: 'RecipeImages',
};
</script>

<style scoped>
.recipe-images {
    position: relative;
    display: block;
    width: 100%;
    max-width: 950px;
    margin: 0 auto 1rem;
    text-align: center;
}

.slides {
    display: flex;
    align-items: center;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    scrollbar-width: none;
}

@media (prefers-reduced-motion: no-preference) {
    .slides {
        scroll-behavior: smooth;
    }
}

.slide {
    flex: 0 0 100%;
    scroll-snap-align: start;
    scroll-snap-stop: always;
}

img {
    display: block;
    width: 100%;
    background-color: #bebdbd;
    cursor: pointer;
}

.collapsed .slide {
    overflow: hidden;
    height: 40vh;
}

.collapsed img {
    margin-top: 20vh;
    transform: translateY(-50%);
}

.navigation {
    position: absolute;
    top: 50%;
    display: flex;
    width: 44px;
    height: 44px;
    align-items: center;
    justify-content: center;
    padding: 0;
    border: 0;
    border-radius: 50%;
    margin: 0;
    background-color: rgb(0 0 0 / 50%);
    color: #fff;
    transform: translateY(-50%);
}

.navigation:hover,
.navigation:focus-visible {
    background-color: rgb(0 0 0 / 75%);
}

.navigation.previous {
    inset-inline-start: 0.5rem;
}

.navigation.next {
    inset-inline-end: 0.5rem;
}

[dir='rtl'] .navigation > * {
    transform: scaleX(-1);
}

.counter {
    position: absolute;
    bottom: 0.5rem;
    padding: 0 0.75em;
    border-radius: 1em;
    background-color: rgb(0 0 0 / 50%);
    color: #fff;
    inset-inline-end: 0.5rem;
    pointer-events: none;
}

@media print {
    .recipe-images:not(.printable),
    .slide:not(:first-child),
    .navigation,
    .counter {
        display: none !important;
    }
}
</style>
