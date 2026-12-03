<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Unit\Media\DataType;

use OxidEsales\MediaLibrary\Image\DataTransfer\ImageSize;
use OxidEsales\MediaLibrary\Media\DataType\Media;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Media::class)]
class MediaTest extends TestCase
{
    #[Test]
    public function getters(): void
    {
        $imageSize = new ImageSize(100, 100);

        $sut = new Media(
            oxid: 'someOxid',
            fileName: 'filename.jpg',
            fileSize: 25,
            fileType: 'image/gif',
            imageSize: $imageSize,
            folderId: 'someFolderId',
            folderName: 'someFolderName',
            mediaAltText: $altText = uniqid()
        );

        $this->assertSame('someOxid', $sut->getOxid());
        $this->assertSame('filename.jpg', $sut->getFileName());
        $this->assertSame(25, $sut->getFileSize());
        $this->assertSame('image/gif', $sut->getFileType());
        $this->assertSame($imageSize, $sut->getImageSize());
        $this->assertSame('someFolderId', $sut->getFolderId());
        $this->assertSame('someFolderName', $sut->getFolderName());
        $this->assertSame($altText, $sut->getMediaAltText());
    }

    #[Test]
    public function optionalDefaults(): void
    {
        $sut = new Media(
            oxid: 'someOxid',
            fileName: 'someFileName.jpg'
        );

        $this->assertSame('someOxid', $sut->getOxid());
        $this->assertSame('someFileName.jpg', $sut->getFileName());
        $this->assertSame(0, $sut->getFileSize());
        $this->assertSame('', $sut->getFileType());
        $this->assertEquals(new ImageSize(0, 0), $sut->getImageSize());
        $this->assertSame('', $sut->getFolderId());
        $this->assertSame('', $sut->getFolderName());
        $this->assertSame('', $sut->getMediaAltText());
    }

    #[Test]
    public function getPath(): void
    {
        $sut = new Media(
            oxid: uniqid('oxid'),
            fileName: $fileName = uniqid('fileName'),
            folderName: $folderName = uniqid('folder') . '/' . uniqid('subFolder'),
        );

        $this->assertSame($folderName . '/' . $fileName, $sut->getPath());
    }

    #[Test]
    public function getPathInTheRootFolder(): void
    {
        $sut = new Media(oxid: uniqid('oxid'), fileName: $fileName = uniqid('fileName'));

        $this->assertSame($fileName, $sut->getPath());
    }

    #[DataProvider('isDirectoryDataProvider')]
    #[Test]
    public function isDirectory(string $fileType, bool $expectedResult): void
    {
        $sut = new Media(
            oxid: 'someOxid',
            fileName: 'filename.jpg',
            fileSize: 25,
            fileType: $fileType,
            imageSize: $this->createStub(ImageSize::class),
            folderId: 'someFolderId'
        );

        $this->assertSame($expectedResult, $sut->isDirectory());
    }

    public static function isDirectoryDataProvider(): \Generator
    {
        yield "some gif image filetype" => ['fileType' => 'image/gif', 'expectedResult' => false];
        yield "some jpeg image filetype" => ['fileType' => 'image/jpeg', 'expectedResult' => false];
        yield "directory media type" => ['fileType' => Media::FILETYPE_DIRECTORY, 'expectedResult' => true];
    }
}
