<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Media\Service;

use OxidEsales\MediaLibrary\Image\Service\ThumbnailServiceInterface;
use OxidEsales\MediaLibrary\Media\DataType\Media as MediaDataType;
use OxidEsales\MediaLibrary\Media\DataType\MediaInterface;
use OxidEsales\MediaLibrary\Media\Exception\MediaNotFoundException;
use OxidEsales\MediaLibrary\Media\Repository\MediaRepositoryInterface;
use OxidEsales\MediaLibrary\Service\FileSystemServiceInterface;
use OxidEsales\MediaLibrary\Service\NamingServiceInterface;

class MediaService implements MediaServiceInterface
{
    public function __construct(
        protected NamingServiceInterface $namingService,
        protected MediaRepositoryInterface $mediaRepository,
        private FileSystemServiceInterface $fileSystemService,
        protected MediaResourceInterface $mediaResource,
        protected ThumbnailServiceInterface $thumbnailService,
        private readonly MediaObjectResourceInterface $mediaObjectResource,
        private readonly MediaDeletionPolicyServiceInterface $mediaDeletionPolicy,
    ) {
    }

    public function upload(string $uploadedFilePath, string $folderId, string $fileName): MediaInterface
    {
        $newMediaId = $this->namingService->getUniqueId();
        $folderName = '';

        if ($folderId) {
            $folder = $this->mediaRepository->getMediaById($folderId);
            $folderName = $folder->getFileName();
        }

        $newMediaPath = $this->mediaResource->getPossibleMediaFilePath(
            $folderName,
            $this->namingService->sanitizeFilename($fileName)
        );

        $this->fileSystemService->moveUploadedFile($uploadedFilePath, $newMediaPath->getPath());

        $newMedia = new MediaDataType(
            oxid: $newMediaId,
            fileName: $newMediaPath->getFileName(),
            fileSize: $this->fileSystemService->getFileSize($newMediaPath->getPath()),
            fileType: $this->fileSystemService->getMimeType($newMediaPath->getPath()),
            imageSize: $this->fileSystemService->getImageSize($newMediaPath->getPath()),
            folderId: $folderId,
        );

        $this->mediaRepository->addMedia($newMedia);

        return $this->mediaRepository->getMediaById($newMediaId);
    }

    public function rename(string $mediaId, string $newMediaName): MediaInterface
    {
        $currentMedia = $this->mediaRepository->getMediaById($mediaId);

        // todo: move sanitize up, as it does not belong here
        $uniqueFileName = $this->mediaResource->getPossibleMediaFilePath(
            folderName: $currentMedia->getFolderName(),
            fileName: $this->namingService->sanitizeFilename($newMediaName)
        );

        $this->thumbnailService->deleteMediaThumbnails($currentMedia);

        $this->fileSystemService->rename(
            $this->mediaObjectResource->getPathToMedia($currentMedia),
            $uniqueFileName->getPath()
        );

        return $this->mediaRepository->renameMedia($mediaId, $uniqueFileName->getFileName());
    }

    public function moveToFolder(string $mediaId, string $folderId): void
    {
        $media = $this->mediaRepository->getMediaById($mediaId);
        if ($media->getFolderId() === $folderId) {
            return;
        }

        $folderName = '';
        if ($folderId !== '') {
            $folderName = $this->mediaRepository->getMediaById($folderId)->getFileName();
        }

        $this->thumbnailService->deleteMediaThumbnails($media);

        $uniqueFileName = $this->mediaResource->getPossibleMediaFilePath(
            folderName: $folderName,
            fileName: $media->getFileName()
        );

        if ($uniqueFileName->getFileName() !== $media->getFileName()) {
            $this->mediaRepository->renameMedia($mediaId, $uniqueFileName->getFileName());
        }

        $this->fileSystemService->rename(
            $this->mediaObjectResource->getPathToMedia($media),
            $uniqueFileName->getPath()
        );

        $this->mediaRepository->changeMediaFolderId($mediaId, $folderId);
    }

    public function delete(array $ids): void
    {
        $this->mediaDeletionPolicy->validateMediaDeletion($ids);

        foreach ($ids as $mediaId) {
            try {
                $this->deleteMedia($this->mediaRepository->getMediaById($mediaId));
            } catch (MediaNotFoundException) {
            }
        }
    }

    public function deleteMedia(MediaInterface $media): void
    {
        $this->fileSystemService->delete(
            $this->mediaObjectResource->getPathToMedia($media)
        );
        $this->thumbnailService->deleteMediaThumbnails($media);
        $this->mediaRepository->deleteMedia($media->getOxid());
    }

    public function getMediaById(string $mediaId): MediaInterface
    {
        return $this->mediaRepository->getMediaById($mediaId);
    }
}
