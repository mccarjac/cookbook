<?php

// SPDX-FileCopyrightText: 2026 Nextcloud cookbook contributors
//
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Cookbook\tests\Unit\Helper\Filter\JSON;

use OCA\Cookbook\Helper\Filter\JSON\FixAdditionalImagesFilter;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Cookbook\Helper\Filter\JSON\FixAdditionalImagesFilter
 */
class FixAdditionalImagesFilterTest extends TestCase {
	public static function dpApply() {
		yield 'missing entry stays missing' => [['image' => 'a'], ['image' => 'a'], false];
		yield 'valid entry' => [
			['image' => 'a', 'additionalImages' => ['b', 'c']],
			['image' => 'a', 'additionalImages' => ['b', 'c']],
			false,
		];
		yield 'invalid, empty and duplicate entries' => [
			['image' => 'a', 'additionalImages' => ['', 'a', ' b ', 'b', 3, ['c']]],
			['image' => 'a', 'additionalImages' => ['b']],
			true,
		];
		yield 'single string' => [
			['image' => 'a', 'additionalImages' => 'b'],
			['image' => 'a', 'additionalImages' => ['b']],
			true,
		];
		yield 'missing primary image' => [
			['image' => '', 'additionalImages' => ['b', 'c']],
			['image' => 'b', 'additionalImages' => ['c']],
			true,
		];
		yield 'generated URLs' => [
			['image' => 'a', 'additionalImageUrls' => ['/x']],
			['image' => 'a'],
			true,
		];
	}

	/** @dataProvider dpApply */
	public function testApply(array $input, array $expected, bool $changed): void {
		$this->assertSame($changed, (new FixAdditionalImagesFilter())->apply($input));
		$this->assertSame($expected, $input);
	}
}
