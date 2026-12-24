<?php

// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cookbook\tests\unit\Helper\ImageService;

use OCA\Cookbook\Exception\RecipeImageExistsException;
use OCA\Cookbook\Helper\ImageService\ImageFileHelper;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\NotFoundException;
use OCP\IL10N;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * @covers OCA\Cookbook\Helper\ImageService\ImageFileHelper
 * @covers OCA\Cookbook\Exception\RecipeImageExistsException
 */
class ImageFileHelperTest extends TestCase {
	/**
	 * @var ImageFileHelper
	 */
	private $dut;

	/**
	 * @var MockObject|Folder
	 */
	private $folder;

	protected function setUp(): void {
		parent::setUp();

		/**
		 * @var Stub|IL10N $l
		 */
		$l = $this->createStub(IL10N::class);
		$l->method('t')->willReturnArgument(0);

		$this->folder = $this->createMock(Folder::class);

		$this->dut = new ImageFileHelper($l);
	}

	public static function dpExisting() {
		yield [true];
		yield [false];
	}

	/**
	 * @dataProvider dpExisting
	 * @param mixed $present
	 */
	public function testHasImage($present) {
		$this->folder->method('nodeExists')->with('full.jpg')->willReturn($present);

		$this->assertEquals($present, $this->dut->hasImage($this->folder));
	}

	public function testGetImage() {
		$file = $this->createStub(File::class);
		$this->folder->method('get')->with('full.jpg')->willReturn($file);
		$this->assertSame($file, $this->dut->getImage($this->folder));
	}

	/**
	 * @dataProvider dpExisting
	 * @param mixed $existing
	 */
	public function testDropImage($existing) {
		/**
		 * @var MockObject|File $file
		 */
		$file = $this->createMock(File::class);
		$this->folder->method('nodeExists')->with('full.jpg')->willReturn($existing);

		if ($existing) {
			$this->folder->method('get')->with('full.jpg')->willReturn($file);
			$file->expects($this->once())->method('delete');
		} else {
			$this->folder->method('get')->with('full.jpg')->willThrowException(new NotFoundException());
			$file->expects($this->never())->method('delete');
		}

		$this->dut->dropImage($this->folder);
	}

	/**
	 * @dataProvider dpExisting
	 * @param mixed $existing
	 */
	public function testCreateImage($existing) {
		$this->folder->method('nodeExists')->with('full.jpg')->willReturn($existing);
		$file = $this->createStub(File::class);
		$this->folder->method('newFile')->with('full.jpg')->willReturn($file);

		if ($existing) {
			$this->expectException(RecipeImageExistsException::class);
		}

		$this->assertSame($file, $this->dut->createImage($this->folder));
	}

	public function testGetAdditionalImage(): void {
		$key = str_repeat('a', 64);
		$file = $this->createStub(File::class);
		$this->folder->method('nodeExists')->with("image-$key.jpg")->willReturn(true);
		$this->folder->method('get')->with("image-$key.jpg")->willReturn($file);
		$this->assertSame($file, $this->dut->getAdditionalImage($this->folder, $key));
	}

	public function testGetMissingAdditionalImage(): void {
		$this->folder->method('nodeExists')->willReturn(false);
		$this->assertNull($this->dut->getAdditionalImage($this->folder, str_repeat('a', 64)));
	}

	public static function dpInvalidKeys() {
		yield [''];
		yield ['/../../secret'];
		yield [str_repeat('a', 63)];
		yield [str_repeat('A', 64)];
	}

	/**
	 * @dataProvider dpInvalidKeys
	 */
	public function testGetAdditionalImageWithInvalidKey(string $key): void {
		$this->folder->expects($this->never())->method('nodeExists');
		$this->folder->expects($this->never())->method('get');
		$this->assertNull($this->dut->getAdditionalImage($this->folder, $key));
	}

	public function testCreateAdditionalImage(): void {
		$key = str_repeat('a', 64);
		$this->folder->expects($this->once())->method('newFile')->with("image-$key.jpg", 'data');
		$this->dut->createAdditionalImage($this->folder, $key, 'data');
	}

	public function testDropAdditionalImagesExcept(): void {
		$kept = str_repeat('a', 64);
		$dropped = str_repeat('b', 64);
		$nodes = [];
		foreach (["image-$kept.jpg", "image-$dropped.jpg", 'full.jpg', 'image-own.jpg', 'recipe.json'] as $name) {
			$node = $this->createMock(File::class);
			$node->method('getName')->willReturn($name);
			$node->expects($name === "image-$dropped.jpg" ? $this->once() : $this->never())->method('delete');
			$nodes[] = $node;
		}
		$this->folder->method('getDirectoryListing')->willReturn($nodes);

		$this->dut->dropAdditionalImagesExcept($this->folder, [$kept]);
	}
}
