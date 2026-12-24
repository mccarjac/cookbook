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
                v-for="(source, idx) in rows"
                :key="idx"
                class="input-container"
            >
                <button
                    type="button"
                    class="primary-button"
                    :disabled="!source.trim()"
                    :aria-pressed="idx === primaryIndex"
                    :title="
                        idx === primaryIndex
                            ? t('cookbook', 'Primary image')
                            : t('cookbook', 'Use as primary image')
                    "
                    @click="makePrimary(idx)"
                >
                    <StarIcon v-if="idx === primaryIndex" :size="20" />
                    <StarOutlineIcon v-else :size="20" />
                </button>
                <span class="preview">
                    <img
                        v-if="previewUrls[source]"
                        :src="previewUrls[source]"
                        alt=""
                        loading="lazy"
                    />
                    <ImageIcon v-else :size="20" />
                </span>
                <input
                    :value="source"
                    type="text"
                    :aria-label="
                        idx === primaryIndex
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
                    v-if="rows.length > 1"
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
import { ref, watch } from 'vue';
import type { PropType } from 'vue';
import { FilePickerType, getFilePickerBuilder } from '@nextcloud/dialogs';
import ImageIcon from 'icons/Image.vue';
import StarIcon from 'icons/Star.vue';
import StarOutlineIcon from 'icons/StarOutline.vue';

const t = window.t;

defineProps({
    fieldLabel: { type: String, default: '' },
    /** The URLs of the stored images by their source */
    previewUrls: {
        type: Object as PropType<Record<string, string>>,
        default: () => ({}),
    },
});

const image = defineModel<string>('image', { default: '' });
const additionalImages = defineModel<string[]>('additionalImages', {
    default: () => [],
});

/**
 * The sources of all images in the order they are displayed
 */
const rows = ref([image.value, ...additionalImages.value]);
const primaryIndex = ref(0);

const withPrimaryFirst = () => [
    rows.value[primaryIndex.value],
    ...rows.value.filter((_, i) => i !== primaryIndex.value),
];

const updateModels = () => {
    const [primary, ...others] = withPrimaryFirst();
    image.value = primary;
    additionalImages.value = others;
};

// Only take over external changes to keep the order of the rows while editing
watch([image, additionalImages], ([primary, others]) => {
    const images = [primary, ...others];
    if (JSON.stringify(images) !== JSON.stringify(withPrimaryFirst())) {
        rows.value = images;
        primaryIndex.value = 0;
    }
});

const setImage = (idx: number, source: string) => {
    rows.value[idx] = source;
    updateModels();
};

const onInput = (idx: number, e: Event) => {
    setImage(idx, (e.target as HTMLInputElement).value);
};

const addImage = () => {
    rows.value.push('');
    updateModels();
};

const removeImage = (idx: number) => {
    rows.value.splice(idx, 1);
    if (idx === primaryIndex.value) {
        primaryIndex.value = 0;
    } else if (idx < primaryIndex.value) {
        primaryIndex.value -= 1;
    }
    updateModels();
};

const makePrimary = (idx: number) => {
    primaryIndex.value = idx;
    updateModels();
};

const pickImage = (idx: number) => {
    const filePicker = getFilePickerBuilder(
        t('cookbook', 'Path to your recipe image'),
    )
        .addMimeTypeFilter('image/jpeg')
        .addMimeTypeFilter('image/png')
        .setType(FilePickerType.Choose)
        .build();
    filePicker
        .pick()
        .then((path) => {
            setImage(idx, String(path));
        })
        .catch(() => {
            // The user closed the file picker without selecting an image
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

.preview {
    display: flex;
    overflow: hidden;
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    background-color: var(--color-background-dark);
    color: var(--color-text-maxcontrast);
}

.preview > img {
    width: 100%;
    height: 100%;
    object-fit: cover;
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
