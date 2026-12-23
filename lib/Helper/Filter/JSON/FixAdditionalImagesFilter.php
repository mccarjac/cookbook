<?php

// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-only OR AGPL-3.0-or-later

namespace OCA\Cookbook\Helper\Filter\JSON;

/**
 * Fix the list of additional images.
 *
 * The entry is optional. If present, it is a list of unique, non-empty image sources without the primary image.
 * If a recipe has additional images but no primary one, the first additional image becomes the primary image.
 */
class FixAdditionalImagesFilter extends AbstractJSONFilter {
	private const ADDITIONAL_IMAGES = 'additionalImages';

	#[\Override]
	public function apply(array &$json): bool {
		$original = $json;

		// The URLs are generated for each response and must not be stored.
		unset($json['additionalImageUrls']);

		if (isset($json[self::ADDITIONAL_IMAGES])) {
			$images = array_filter((array)$json[self::ADDITIONAL_IMAGES], 'is_string');
			$images = array_filter(array_map('trim', $images), fn ($image) => $image !== '');

			if (!$json['image'] && $images) {
				$json['image'] = reset($images);
			}

			$json[self::ADDITIONAL_IMAGES] = array_values(array_unique(array_diff($images, [$json['image']])));
		}

		return $json !== $original;
	}
}
