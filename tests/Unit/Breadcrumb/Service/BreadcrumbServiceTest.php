<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Unit\Breadcrumb\Service;

use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use OxidEsales\MediaLibrary\Breadcrumb\DTO\BreadcrumbInterface;
use OxidEsales\MediaLibrary\Breadcrumb\Service\BreadcrumbService;
use OxidEsales\MediaLibrary\Breadcrumb\Service\BreadcrumbServiceInterface;
use OxidEsales\MediaLibrary\Media\DataType\MediaInterface;
use OxidEsales\MediaLibrary\Media\Repository\FolderPathRepositoryInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(BreadcrumbService::class)]
class BreadcrumbServiceTest extends TestCase
{
    #[Test]
    public function emptyFolderIdReturnsActiveRootOnly(): void
    {
        $rootTranslation = uniqid('rootTranslation');
        $shopAdapterMock = $this->createStub(ShopAdapterInterface::class);
        $shopAdapterMock->method('translateString')
            ->willReturnMap([
                ['DD_MEDIA_BREADCRUMB_ROOT', $rootTranslation],
            ]);

        $sut = $this->getSut(
            shopAdapter: $shopAdapterMock,
        );

        $result = $sut->getBreadcrumbs(folderId: '');

        $this->assertSame(1, count($result));

        /** @var BreadcrumbInterface $breadcrumb */
        $breadcrumb = array_shift($result);
        $this->assertSame($rootTranslation, $breadcrumb->getName());
        $this->assertTrue($breadcrumb->isActive());
    }

    #[Test]
    public function folderIdReturnsRootAndAllFoldersDownToTheActiveOne(): void
    {
        $folderId = uniqid('folderId');
        $folderPathRepositoryMock = $this->createMock(FolderPathRepositoryInterface::class);
        $folderPathRepositoryMock->method('getFolderChain')
            ->with($folderId)
            ->willReturn([
                $this->createConfiguredStub(MediaInterface::class, ['getFileName' => $topName = uniqid('top')]),
                $this->createConfiguredStub(MediaInterface::class, ['getFileName' => $subName = uniqid('sub')]),
            ]);

        $rootTranslation = uniqid('rootTranslation');
        $shopAdapterMock = $this->createStub(ShopAdapterInterface::class);
        $shopAdapterMock->method('translateString')
            ->willReturnMap([
                ['DD_MEDIA_BREADCRUMB_ROOT', $rootTranslation],
            ]);

        $sut = $this->getSut(
            folderPathRepository: $folderPathRepositoryMock,
            shopAdapter: $shopAdapterMock,
        );

        $result = $sut->getBreadcrumbs($folderId);

        $this->assertSame(
            [[$rootTranslation, false], [$topName, false], [$subName, true]],
            array_map(
                fn (BreadcrumbInterface $breadcrumb) => [$breadcrumb->getName(), $breadcrumb->isActive()],
                $result
            )
        );
    }

    private function getSut(
        ?FolderPathRepositoryInterface $folderPathRepository = null,
        ?ShopAdapterInterface $shopAdapter = null,
    ): BreadcrumbServiceInterface {
        $folderPathRepository ??= $this->createStub(FolderPathRepositoryInterface::class);
        $shopAdapter ??= $this->createStub(ShopAdapterInterface::class);

        return new BreadcrumbService(
            folderPathRepository: $folderPathRepository,
            shopAdapter: $shopAdapter,
        );
    }
}
