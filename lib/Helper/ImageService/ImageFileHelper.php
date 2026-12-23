<?php

// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-only OR AGPL-3.0-or-later

namespace OCA\Cookbook\Helper\ImageService;

use OCA\Cookbook\Exception\RecipeImageExistsException;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;
use OCP\IL10N;

class ImageFileHelper {
	private const NAME_MAIN = ImageSize::NAME_MAP[ImageSize::PRIMARY_IMAGE];
	private const PATTERN_ADDITIONAL = '/\Aimage-[0-9a-f]{64}\.jpg\z/';

	/**
	 * @var IL10N
	 */
	private $l;

	public function __construct(
		IL10N $l,
	) {
		$this->l = $l;
	}

	/**
	 * Get the main image from a recipe
	 *
	 * @param Folder $recipeFolder The folder of the recipe
	 * @return File The image file
	 * @throws NotFoundException if no image has been found
	 * @todo Do not use low-level functions of NC core here.
	 */
	public function getImage(Folder $recipeFolder): File {
		return $recipeFolder->get(self::NAME_MAIN);
	}

	/**
	 * Check if a recipe folder contains an image
	 *
	 * @param Folder $recipeFolder The folder of the recipe to check
	 * @return bool true, if there is an image present
	 */
	public function hasImage(Folder $recipeFolder): bool {
		return $recipeFolder->nodeExists(self::NAME_MAIN);
	}

	/**
	 * Drop the image of a recipe
	 *
	 * @param Folder $recipeFolder The folder containing the recipe
	 */
	public function dropImage(Folder $recipeFolder): void {
		if ($recipeFolder->nodeExists(self::NAME_MAIN)) {
			$recipeFolder->get(self::NAME_MAIN)->delete();
		}
	}

	/**
	 * Create an image for a recipe
	 *
	 * @param Folder $recipeFolder The folder containing the recipe files.
	 * @return File The image object for the recipe
	 * @throws RecipeImageExistsException if the folder has already a image file present.
	 * @throws NotPermittedException If the image file could not be generated.
	 */
	public function createImage(Folder $recipeFolder): File {
		if ($this->hasImage($recipeFolder)) {
			throw new RecipeImageExistsException(
				$this->l->t('The recipe has already an image file. Cannot create a new one.')
			);
		} else {
			return $recipeFolder->newFile(self::NAME_MAIN);
		}
	}

	/**
	 * Get an additional image of a recipe
	 *
	 * @param Folder $recipeFolder The folder containing the recipe files
	 * @param string $key The key identifying the additional image
	 * @return ?File The image file or null if there is no such image
	 */
	public function getAdditionalImage(Folder $recipeFolder, string $key): ?File {
		$filename = $this->getAdditionalImageName($key);
		if (preg_match(self::PATTERN_ADDITIONAL, $filename) !== 1 || !$recipeFolder->nodeExists($filename)) {
			return null;
		}

		$file = $recipeFolder->get($filename);
		return $file instanceof File ? $file : null;
	}

	/**
	 * Store an additional image in the recipe folder
	 *
	 * @param Folder $recipeFolder The folder containing the recipe files
	 * @param string $key The key identifying the additional image
	 * @param string $data The image data
	 * @throws NotPermittedException If the image file could not be created
	 */
	public function createAdditionalImage(Folder $recipeFolder, string $key, string $data): void {
		$recipeFolder->newFile($this->getAdditionalImageName($key), $data);
	}

	/**
	 * Drop all additional images except for the given ones
	 *
	 * @param Folder $recipeFolder The folder containing the recipe files
	 * @param string[] $keysToKeep The keys of the additional images to keep
	 */
	public function dropAdditionalImagesExcept(Folder $recipeFolder, array $keysToKeep): void {
		$namesToKeep = array_map(fn ($key) => $this->getAdditionalImageName($key), $keysToKeep);

		foreach ($recipeFolder->getDirectoryListing() as $node) {
			$name = $node->getName();
			if (preg_match(self::PATTERN_ADDITIONAL, $name) === 1 && !in_array($name, $namesToKeep, true)) {
				$node->delete();
			}
		}
	}

	private function getAdditionalImageName(string $key): string {
		return "image-$key.jpg";
	}
}
