<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Unit\Media\Repository;

use OxidEsales\MediaLibrary\Image\Service\ThumbnailResourceInterface;
use OxidEsales\MediaLibrary\Media\Repository\MediaFactory;
use OxidEsales\MediaLibrary\Media\Repository\MediaFactoryInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(MediaFactory::class)]
class MediaFactoryTest extends TestCase
{
    #[Test]
    public function fromDatabaseArray(): void
    {
        $sut = $this->getSut();
        $fileNameValue = 'filenameValue';
        $fileTypeValue = 'filetypeValue';
        $altTextValue = 'Sample alt text';

        $data = [
            'OXID' => 'oxidValue',
            'OXSHOPID' => 2,
            'DDFILENAME' => $fileNameValue,
            'DDFILESIZE' => 123,
            'DDFILETYPE' => $fileTypeValue,
            'DDIMAGESIZE' => '100x200',
            'DDFOLDERID' => 'someFolderId',
            'OXTIMESTAMP' => '2023-10-30 12:53:10',
            'FOLDERNAME' => 'someFolderName',
            'OXALTSHORTTEXT' => $altTextValue
        ];

        $result = $sut->fromDatabaseArray($data);

        $this->assertSame('oxidValue', $result->getOxid());
        $this->assertSame($fileNameValue, $result->getFileName());
        $this->assertSame(123, $result->getFileSize());
        $this->assertSame($fileTypeValue, $result->getFileType());
        $this->assertSame('someFolderId', $result->getFolderId());
        $this->assertSame('someFolderName', $result->getFolderName());
        $this->assertSame($altTextValue, $result->getMediaAltText());

        $size = $result->getImageSize();
        $this->assertSame(100, $size->getWidth());
        $this->assertSame(200, $size->getHeight());
    }

    private function getSut(
        ?ThumbnailResourceInterface $thumbnailResource = null
    ): MediaFactoryInterface {
        return new MediaFactory();
    }
}
