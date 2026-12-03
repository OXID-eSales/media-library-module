<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Integration\Media\Repository;

use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\MediaLibrary\Media\DataType\MediaInterface;
use OxidEsales\MediaLibrary\Media\Repository\FolderPathRepository;
use OxidEsales\MediaLibrary\Media\Repository\FolderPathRepositoryInterface;
use OxidEsales\MediaLibrary\Media\Repository\MediaFactoryInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;

#[CoversClass(FolderPathRepository::class)]
class FolderPathRepositoryTest extends RepositoryIntegrationTestCase
{
    #[Test]
    public function getFolderChain(): void
    {
        $topId = $this->createFolder($topName = uniqid('top'));
        $middleId = $this->createFolder($middleName = uniqid('middle'), $topId);
        $bottomId = $this->createFolder($bottomName = uniqid('bottom'), $middleId);

        $result = $this->getSut()->getFolderChain($bottomId);

        $this->assertSame(
            [$topId, $middleId, $bottomId],
            array_map(fn (MediaInterface $folder) => $folder->getOxid(), $result)
        );
        $this->assertSame(
            [$topName, $topName . '/' . $middleName, $topName . '/' . $middleName . '/' . $bottomName],
            array_map(fn (MediaInterface $folder) => $folder->getPath(), $result)
        );
    }

    #[Test]
    public function getFolderChainOfTheRootFolderIsEmpty(): void
    {
        $this->assertSame([], $this->getSut()->getFolderChain(''));
    }

    #[Test]
    public function getFolderChainStopsAtAMissingParentFolder(): void
    {
        $folderId = $this->createFolder($folderName = uniqid('folder'), uniqid('missingParent'));

        $result = $this->getSut()->getFolderChain($folderId);

        $this->assertCount(1, $result);
        $this->assertSame($folderName, $result[0]->getPath());
    }

    #[Test]
    public function getFolderChainStopsAtACircularReference(): void
    {
        $firstId = uniqid('first');
        $secondId = $this->createFolder(uniqid('second'), $firstId);
        $this->createFolder(uniqid('first'), $secondId, $firstId);

        $this->assertCount(2, $this->getSut()->getFolderChain($secondId));
    }

    #[Test]
    public function getFolderPath(): void
    {
        $topId = $this->createFolder($topName = uniqid('top'));
        $subId = $this->createFolder($subName = uniqid('sub'), $topId);

        $sut = $this->getSut();

        $this->assertSame($topName . '/' . $subName, $sut->getFolderPath($subId));
        $this->assertSame('', $sut->getFolderPath(''));
    }

    #[Test]
    public function getFolderIdByPath(): void
    {
        $topId = $this->createFolder($topName = uniqid('top'));
        $subId = $this->createFolder($subName = uniqid('sub'), $topId);
        $this->createFolder($subName, $this->createFolder(uniqid('otherTop')));

        $sut = $this->getSut();

        $this->assertSame($subId, $sut->getFolderIdByPath($topName . '/' . $subName));
        $this->assertSame($topId, $sut->getFolderIdByPath($topName));
        $this->assertSame('', $sut->getFolderIdByPath(''));
        $this->assertNull($sut->getFolderIdByPath($subName));
    }

    private function createFolder(string $folderName, string $parentFolderId = '', ?string $folderId = null): string
    {
        $folderId ??= uniqid('folderId');
        $this->getAddItemQueryBuilder()->setParameters([
            'OXID' => $folderId,
            'OXSHOPID' => 1,
            'DDFILENAME' => $folderName,
            'DDFILESIZE' => 0,
            'DDFILETYPE' => 'directory',
            'DDIMAGESIZE' => '',
            'DDFOLDERID' => $parentFolderId,
            'OXTIMESTAMP' => date('Y-m-d H:i:s'),
        ])->execute();

        return $folderId;
    }

    private function getSut(): FolderPathRepositoryInterface
    {
        return new FolderPathRepository(
            queryBuilderFactory: $this->get(QueryBuilderFactoryInterface::class),
            mediaFactory: $this->get(MediaFactoryInterface::class),
        );
    }
}
