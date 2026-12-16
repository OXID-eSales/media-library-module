<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Unit\Image\Service;

use org\bovigo\vfs\vfsStream;
use OxidEsales\MediaLibrary\Image\DataTransfer\ImageSize;
use OxidEsales\MediaLibrary\Image\Service\ThumbnailGeneratorAggregateInterface;
use OxidEsales\MediaLibrary\Image\Service\ThumbnailResourceInterface;
use OxidEsales\MediaLibrary\Image\Service\ThumbnailService;
use OxidEsales\MediaLibrary\Image\Service\ThumbnailServiceInterface;
use OxidEsales\MediaLibrary\Image\ThumbnailGenerator\ThumbnailGeneratorInterface;
use OxidEsales\MediaLibrary\Media\DataType\MediaInterface;
use OxidEsales\MediaLibrary\Media\Service\MediaResourceInterface;
use OxidEsales\MediaLibrary\Service\FileSystemServiceInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ThumbnailService::class)]
class ThumbnailServiceTest extends TestCase
{
    #[Test]
    public function deleteMediaThumbnailsTriggersFilesystemDeleteByGlob(): void
    {
        $sut = $this->getSut(
            thumbnailResource: $thumbnailResourceStub = $this->createStub(ThumbnailResourceInterface::class),
            fileSystemService: $fileSystemServiceSpy = $this->createMock(FileSystemServiceInterface::class),
            tgAgt: $thumbnailGeneratorAggregateStub = $this->createStub(ThumbnailGeneratorAggregateInterface::class),
        );

        $mediaFileName = uniqid();
        $mediaFolderName = uniqid();
        $mediaStub = $this->createStub(MediaInterface::class);
        $mediaStub->method('getFileName')->willReturn($mediaFileName);
        $mediaStub->method('getFolderName')->willReturn($mediaFolderName);

        $thumbGlob = 'exampleThumbGlob';
        $thumbPath = 'exampleThumbPath';
        $thumbnailResourceStub->method('getPathToThumbnailFiles')->willReturnMap([[$mediaFolderName, $thumbPath]]);

        $thumbnailGeneratorStub = $this->createStub(ThumbnailGeneratorInterface::class);
        $thumbnailGeneratorAggregateStub->method('getSupportedGenerator')->willReturn($thumbnailGeneratorStub);
        $thumbnailGeneratorStub->method('getThumbnailsGlob')->willReturnMap([[$mediaFileName, $thumbGlob]]);

        $fileSystemServiceSpy->expects($this->once())->method('deleteByGlob')->with($thumbPath, $thumbGlob);

        $sut->deleteMediaThumbnails($mediaStub);
    }

    #[Test]
    public function getThumbnailUrlTriggersDefaultThumbnailCreation(): void
    {
        $vfsRootPath = vfsStream::setup('root', 0777, [])->url();

        $sut = $this->getSut(
            thumbnailResource: $thumbnailResourceMock = $this->createStub(ThumbnailResourceInterface::class),
            fileSystemService: $fileSystemSpy = $this->createMock(FileSystemServiceInterface::class),
            tgAgt: $thumbnailGeneratorAggregateMock = $this->createStub(ThumbnailGeneratorAggregateInterface::class),
            imageResource: $mediaResourceMock = $this->createStub(MediaResourceInterface::class),
        );

        $folderName = 'someFolderName';
        $fileName = 'someFileName';

        $thumbnailFileName = 'someThumbnailName';
        $defaultSizeStub = new ImageSize(100, 100);
        $thumbnailFolder = $vfsRootPath . '/thumbs';
        $thumbnailUrlFolder = 'someUrlToThumbFolder';
        $defaultCropFlag = true;
        $expectedUrl = $thumbnailUrlFolder . '/' . $thumbnailFileName;

        $thumbnailResourceMock->method('getUrlToThumbnailFile')
            ->willReturnMap([[$thumbnailFileName, $folderName, $expectedUrl]]);
        $thumbnailResourceMock->method('getPathToThumbnailFiles')->willReturnMap([[$folderName, $thumbnailFolder]]);
        $thumbnailResourceMock->method('getPathToThumbnailFile')
            ->willReturnMap([[$thumbnailFileName, $folderName, $thumbnailFolder . '/' . $thumbnailFileName]]);
        $thumbnailResourceMock->method('getDefaultThumbnailSize')->willReturn($defaultSizeStub);

        $originalFolder = 'originalFolder';
        $originalFilePath = $originalFolder . '/' . $fileName;
        $mediaResourceMock->method('getPathToMediaFile')->willReturnMap([[$folderName, $fileName, $originalFilePath]]);

        $fileSystemSpy->expects($this->once())->method('ensureDirectory')->with($thumbnailFolder);

        $thumbnailGeneratorSpy = $this->createMock(ThumbnailGeneratorInterface::class);
        $thumbnailGeneratorAggregateMock->method('getSupportedGenerator')
            ->willReturnMap([[$originalFilePath, $thumbnailGeneratorSpy]]);
        $thumbnailGeneratorSpy->method('getThumbnailFileName')
            ->willReturnMap([[$fileName, $defaultSizeStub, $defaultCropFlag, $thumbnailFileName]]);
        $thumbnailGeneratorSpy->expects($this->once())->method('generateThumbnail')
            ->with(
                $originalFilePath,
                $thumbnailFolder . '/' . $thumbnailFileName,
                $defaultSizeStub,
                $defaultCropFlag
            );

        $this->assertSame($expectedUrl, $sut->ensureAndGetThumbnailUrl($folderName, $fileName));
    }

    private function getSut(
        ?ThumbnailResourceInterface $thumbnailResource = null,
        ?FileSystemServiceInterface $fileSystemService = null,
        ?ThumbnailGeneratorAggregateInterface $tgAgt = null,
        ?MediaResourceInterface $imageResource = null,
    ): ThumbnailServiceInterface {
        return new ThumbnailService(
            thumbnailResource: $thumbnailResource ?? $this->createStub(ThumbnailResourceInterface::class),
            fileSystemService: $fileSystemService ?? $this->createStub(FileSystemServiceInterface::class),
            thumbnailGeneratorAggregate: $tgAgt ?? $this->createStub(ThumbnailGeneratorAggregateInterface::class),
            mediaResource: $imageResource ?? $this->createStub(MediaResourceInterface::class),
        );
    }
}
