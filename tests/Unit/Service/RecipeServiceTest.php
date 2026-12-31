<?php

// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cookbook\tests\Unit\Service;

use OCA\Cookbook\Db\RecipeDb;
use OCA\Cookbook\Exception\ImportException;
use OCA\Cookbook\Exception\InvalidRecipeException;
use OCA\Cookbook\Exception\NoRecipeNameGivenException;
use OCA\Cookbook\Helper\DownloadHelper;
use OCA\Cookbook\Helper\FileSystem\RecipeNameHelper;
use OCA\Cookbook\Helper\Filter\JSON\JSONFilter;
use OCA\Cookbook\Helper\ImageService\ImageConversionHelper;
use OCA\Cookbook\Helper\UserConfigHelper;
use OCA\Cookbook\Helper\UserFolderHelper;
use OCA\Cookbook\Service\HtmlDownloadService;
use OCA\Cookbook\Service\ImageService;
use OCA\Cookbook\Service\RecipeExtractionService;
use OCA\Cookbook\Service\RecipeService;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IL10N;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RecipeServiceTest extends TestCase {
	/** @var RecipeExtractionService|Stub */
	private $extractionService;
	/** @var JSONFilter|Stub */
	private $jsonFilter;
	/** @var UserFolderHelper|Stub */
	private $userFolderHelper;
	/** @var ImageService|MockObject */
	private $imageService;
	/** @var DownloadHelper|MockObject */
	private $downloadHelper;
	/** @var Folder|Stub */
	private $rootUserFolder;
	private RecipeService $sut;

	protected function setUp(): void {
		parent::setUp();

		$downloadService = $this->createStub(HtmlDownloadService::class);
		$downloadService->method('getDom')->willReturn(new \DOMDocument());
		$this->extractionService = $this->createStub(RecipeExtractionService::class);
		$this->jsonFilter = $this->createStub(JSONFilter::class);
		$this->userFolderHelper = $this->createStub(UserFolderHelper::class);
		$this->imageService = $this->createMock(ImageService::class);
		$this->imageService->method('getAdditionalImageKey')->willReturnArgument(0);
		$this->downloadHelper = $this->createMock(DownloadHelper::class);
		$recipeNameHelper = $this->createStub(RecipeNameHelper::class);
		$recipeNameHelper->method('getFolderName')->willReturnArgument(0);
		$imageConversionHelper = $this->createStub(ImageConversionHelper::class);
		$imageConversionHelper->method('getReadableImageData')->willReturnArgument(0);
		$l = $this->createStub(IL10N::class);
		$l->method('t')->willReturnArgument(0);

		$this->rootUserFolder = $this->createStub(Folder::class);
		$root = $this->createStub(IRootFolder::class);
		$root->method('getUserFolder')->willReturn($this->rootUserFolder);

		$this->sut = new RecipeService(
			'user',
			$root,
			$this->createStub(RecipeDb::class),
			$this->createStub(UserConfigHelper::class),
			$this->userFolderHelper,
			$this->imageService,
			$recipeNameHelper,
			$l,
			$this->createStub(LoggerInterface::class),
			$downloadService,
			$this->extractionService,
			$this->jsonFilter,
			$this->downloadHelper,
			$imageConversionHelper,
		);
	}

	public function testDownloadRecipeWithoutNameFailsAtExtractStep(): void {
		$this->extractionService->method('parse')->willReturn(['description' => 'No name']);

		try {
			$this->sut->downloadRecipe('https://example.com/recipe');
			$this->fail('ImportException expected');
		} catch (ImportException $e) {
			$this->assertEquals('extract_recipe', $e->getStep());
			$this->assertEquals('Field "name" is required', $e->getMessage());
		}
	}

	public function testDownloadRecipeWithNameRemovedByFilterFailsAtExtractStep(): void {
		$this->extractionService->method('parse')->willReturn(['name' => 'Name']);
		$this->jsonFilter->method('apply')->willReturn(['name' => '']);

		try {
			$this->sut->downloadRecipe('https://example.com/recipe');
			$this->fail('ImportException expected');
		} catch (ImportException $e) {
			$this->assertEquals('extract_recipe', $e->getStep());
			$this->assertInstanceOf(NoRecipeNameGivenException::class, $e->getPrevious());
		}
	}

	public function testDownloadRecipeSetsUrlBeforeFilters(): void {
		$url = 'https://example.com/recipe';
		$this->extractionService->method('parse')->willReturn(['name' => 'Name', 'image' => '//cdn.example.com/img.jpg']);
		$filtered = null;
		$this->jsonFilter->method('apply')->willReturnCallback(function (array $json) use (&$filtered) {
			$filtered = $json;
			throw new InvalidRecipeException('stop');
		});

		try {
			$this->sut->downloadRecipe($url);
			$this->fail('ImportException expected');
		} catch (ImportException $e) {
			$this->assertEquals($url, $filtered['url']);
		}
	}

	/**
	 * @return Folder|Stub
	 */
	private function prepareStoredRecipe(array $json, ?array &$written): Folder {
		$recipeFile = $this->createStub(File::class);
		$recipeFile->method('getType')->willReturn('file');
		$recipeFile->method('getName')->willReturn('recipe.json');
		$recipeFile->method('getContent')->willReturn(json_encode($json));
		$recipeFile->method('putContent')->willReturnCallback(function ($data) use (&$written) {
			$written = json_decode($data, true);
		});

		$recipeFolder = $this->createStub(Folder::class);
		$recipeFolder->method('getId')->willReturn(42);
		$recipeFolder->method('getPath')->willReturn('/recipes/Cake');
		$recipeFolder->method('getDirectoryListing')->willReturn([$recipeFile]);
		$recipeFolder->method('nodeExists')->willReturn(true);

		$userFolder = $this->createStub(Folder::class);
		$userFolder->method('getById')->willReturn([$recipeFolder]);
		$this->userFolderHelper->method('getFolder')->willReturn($userFolder);
		$this->jsonFilter->method('apply')->willReturnArgument(0);

		return $recipeFolder;
	}

	public function testAddRecipeSwapsPrimaryImageWithoutFetchingAgain(): void {
		$a = 'https://example.com/a.jpg';
		$b = 'https://example.com/b.jpg';
		$recipeFolder = $this->prepareStoredRecipe(['name' => 'Cake', 'image' => $a, 'additionalImages' => [$b]], $written);

		$storedB = $this->createStub(File::class);
		$storedB->method('getContent')->willReturn('data b');
		$this->imageService->method('getAdditionalImageAsFile')->willReturnCallback(fn ($f, $key) => $key === $b ? $storedB : null);
		$this->imageService->method('hasImage')->willReturn(true);
		$this->imageService->method('getImage')->willReturn('data a');

		$this->downloadHelper->expects($this->never())->method('downloadFile');
		$this->imageService->expects($this->once())->method('addAdditionalImage')->with($recipeFolder, $a, 'data a');
		$this->imageService->expects($this->once())->method('setImageData')->with($recipeFolder, 'data b');
		$this->imageService->expects($this->once())->method('dropAdditionalImagesExcept')->with($recipeFolder, [$a]);

		$this->sut->addRecipe(['id' => 42, 'name' => 'Cake', 'image' => $b, 'additionalImages' => [$a]]);

		$this->assertSame([$a], $written['additionalImages']);
	}

	public function testAddRecipeKeepsAdditionalImagesIfNotGiven(): void {
		$recipeFolder = $this->prepareStoredRecipe(['name' => 'Cake', 'image' => '/a.jpg', 'additionalImages' => ['/b.jpg']], $written);
		$this->imageService->method('getAdditionalImageAsFile')->willReturn($this->createStub(File::class));
		$this->imageService->expects($this->once())->method('dropAdditionalImagesExcept')->with($recipeFolder, ['/b.jpg']);

		$this->sut->addRecipe(['id' => 42, 'name' => 'Cake', 'image' => '/a.jpg']);

		$this->assertSame(['/b.jpg'], $written['additionalImages']);
	}

	public function testAddRecipeRemovesAdditionalImagesIfEmpty(): void {
		$recipeFolder = $this->prepareStoredRecipe(['name' => 'Cake', 'image' => '/a.jpg', 'additionalImages' => ['/b.jpg']], $written);
		$this->imageService->expects($this->once())->method('dropAdditionalImagesExcept')->with($recipeFolder, []);

		$this->sut->addRecipe(['id' => 42, 'name' => 'Cake', 'image' => '/a.jpg', 'additionalImages' => []]);

		$this->assertSame([], $written['additionalImages']);
	}

	public function testGetAdditionalImageKeysKeepsPositions(): void {
		$this->rootUserFolder->method('getById')->willReturn([$this->createStub(Folder::class)]);
		$file = $this->createStub(File::class);
		$this->imageService->method('getAdditionalImageAsFile')->willReturnCallback(fn ($f, $key) => $key === '/missing.jpg' ? null : $file);

		$this->assertSame(
			['/a.jpg', null, '/b.jpg'],
			$this->sut->getAdditionalImageKeys(42, ['/a.jpg', '/missing.jpg', '/b.jpg'])
		);
	}

	public function testGetAdditionalImageKeysOfMissingRecipe(): void {
		$this->rootUserFolder->method('getById')->willReturn([]);

		$this->assertSame([null], $this->sut->getAdditionalImageKeys(42, ['/a.jpg']));
	}
}
