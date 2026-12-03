<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Service;

use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use OxidEsales\MediaLibrary\Media\DataType\Media as MediaDataType;
use OxidEsales\MediaLibrary\Media\Repository\MediaRepositoryInterface;
use OxidEsales\MediaLibrary\Media\Service\MediaResourceInterface;
use Symfony\Component\Filesystem\Path;

class FolderService implements FolderServiceInterface
{
    public function __construct(
        protected MediaResourceInterface $mediaResource,
        protected NamingServiceInterface $namingService,
        protected MediaRepositoryInterface $mediaRepository,
        protected FileSystemServiceInterface $fileSystemService,
        protected ShopAdapterInterface $shopAdapter,
    ) {
    }

    public function createCustomDir(string $folderName, string $parentFolderId = ''): MediaDataType
    {
        $parentFolderPath = '';
        if ($parentFolderId !== '') {
            $parentFolderPath = $this->mediaRepository->getMediaById($parentFolderId)->getPath();
        }

        $folderName = $this->namingService->sanitizeFilename($folderName);

        $folderPath = $this->mediaResource->getPathToMediaFiles(Path::join($parentFolderPath, $folderName));
        $folderPath = $this->namingService->getUniqueFilename($folderPath);

        $this->fileSystemService->ensureDirectory($folderPath);

        $newMedia = new MediaDataType(
            oxid: $this->shopAdapter->generateUniqueId(),
            fileName: basename($folderPath),
            fileType: MediaDataType::FILETYPE_DIRECTORY,
            folderId: $parentFolderId,
            folderName: $parentFolderPath,
        );

        $this->mediaRepository->addMedia($newMedia);

        return $newMedia;
    }
}
