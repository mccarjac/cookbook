<!--
SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors

SPDX-License-Identifier: AGPL-3.0-only OR AGPL-3.0-or-later
-->

<template>
    <fieldset>
        <label>
            {{ fieldLabel }}
        </label>
        <div class="images">
            <div
                v-for="(source, idx) in images"
                :key="idx"
                class="input-container"
            >
                <button
                    type="button"
                    class="primary-button"
                    :aria-pressed="idx === 0"
                    :title="
                        idx === 0
                            ? t('cookbook', 'Primary image')
                            : t('cookbook', 'Use as primary image')
                    "
                    @click="makePrimary(idx)"
                >
                    <StarIcon v-if="idx === 0" :size="20" />
                    <StarOutlineIcon v-else :size="20" />
                </button>
                <input
                    :value="source"
                    type="text"
                    :aria-label="
                        idx === 0
                            ? t('cookbook', 'Primary image')
                            : t('cookbook', 'Additional image')
                    "
                    :placeholder="
                        /* prettier-ignore */
                        t('cookbook', 'Enter URL or select from your Nextcloud instance on the right')
                    "
                    @input="onInput(idx, $event)"
                />
                <button
                    type="button"
                    class="pick-button"
                    :title="t('cookbook', 'Pick a local image')"
                    @click="pickImage(idx)"
                >
                    <span class="icon-category-multimedia"></span>
                </button>
                <button
                    v-if="images.length > 1"
                    type="button"
                    class="remove-button"
                    :title="t('cookbook', 'Remove image')"
                    @click="removeImage(idx)"
                >
                    <span class="icon-delete"></span>
                </button>
            </div>
            <button type="button" class="add-button" @click="addImage">
                <span class="icon-add"></span>
                {{ t('cookbook', 'Add image') }}
            </button>
        </div>
    </fieldset>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { FilePickerType, getFilePickerBuilder } from '@nextcloud/dialogs';
import StarIcon from 'icons/Star.vue';
import StarOutlineIcon from 'icons/StarOutline.vue';

const t = window.t;

defineProps({
    fieldLabel: { type: String, default: '' },
});

const image = defineModel<string>('image', { default: '' });
const additionalImages = defineModel<string[]>('additionalImages', {
    default: () => [],
});

/**
 * All images of the recipe, the first one is the primary image
 */
const images = computed({
    get: () => [image.value, ...additionalImages.value],
    set: ([primary = '', ...others]) => {
        image.value = primary;
        additionalImages.value = others;
    },
});

const setImage = (idx: number, source: string) => {
    images.value = images.value.map((s, i) => (i === idx ? source : s));
};

const onInput = (idx: number, e: Event) => {
    setImage(idx, (e.target as HTMLInputElement).value);
};

const addImage = () => {
    images.value = [...images.value, ''];
};

const removeImage = (idx: number) => {
    images.value = images.value.filter((_, i) => i !== idx);
};

const makePrimary = (idx: number) => {
    images.value = [
        images.value[idx],
        ...images.value.filter((_, i) => i !== idx),
    ];
};

const pickImage = (idx: number) => {
    const filePicker = getFilePickerBuilder(
        t('cookbook', 'Path to your recipe image'),
    )
        .addMimeTypeFilter('image/jpeg')
        .addMimeTypeFilter('image/png')
        .setType(FilePickerType.Choose)
        .build();
    filePicker.pick().then((path) => {
        setImage(idx, String(path));
    });
};
</script>

<script lang="ts">
export default {
    name: 'EditImagesField',
};
</script>

<style scoped>
fieldset {
    display: flex;
    flex-direction: column;
    margin-bottom: 1em;
}

@media (min-width: 1200px) {
    fieldset {
        flex-direction: row;
    }
}

.images {
    flex: 1;
}

.input-container {
    display: flex;
    margin-bottom: 0.5em;
}

fieldset > label {
    display: inline-block;
    width: 10em;
    height: 34px;
    font-weight: bold;
    line-height: 17px;
    vertical-align: top;
}

@media (max-width: 1199px) {
    fieldset > label {
        display: block;
    }
}

.input-container > input {
    min-width: 0;
    flex: 1;
    border-radius: 0;
    margin: 0;
}

.images > .input-container > button {
    display: flex;
    width: 3em;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: 0;
    margin: 0;
}

.images > .input-container > button:first-child {
    border-end-start-radius: var(--border-radius);
    border-start-start-radius: var(--border-radius);
}

.images > .input-container > button:last-child {
    border-end-end-radius: var(--border-radius);
    border-start-end-radius: var(--border-radius);
}

.input-container > button > * {
    pointer-events: none;
}

.add-button > .icon-add {
    display: inline-block;
    margin-inline-end: 0.5em;
    vertical-align: middle;
}
</style>
