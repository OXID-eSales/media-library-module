<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Compatibility\Repository;

use Doctrine\DBAL\ForwardCompatibility\Result;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\MediaLibrary\Compatibility\DTO\MediaFileInformationInterface;
use OxidEsales\MediaLibrary\Compatibility\Exception\MediaNotFoundByFileInformationException;
use OxidEsales\MediaLibrary\Media\Repository\FolderPathRepositoryInterface;

class PathMappingRepository implements PathMappingRepositoryInterface
{
    public function __construct(
        private readonly QueryBuilderFactoryInterface $queryBuilderFactory,
        private readonly FolderPathRepositoryInterface $folderPathRepository,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getMediaIdByInformation(MediaFileInformationInterface $fileInformation): string
    {
        $folderId = $this->folderPathRepository->getFolderIdByPath($fileInformation->getFolderName());
        if ($folderId === null) {
            throw $this->getNotFoundException($fileInformation);
        }

        $queryBuilder = $this->queryBuilderFactory->create();
        $queryBuilder->select('m.OXID')
            ->from('ddmedia', 'm')
            ->where('m.DDFILENAME = :filename')
            ->andWhere('m.DDFOLDERID = :folderid')
            ->setParameter('filename', $fileInformation->getFileName())
            ->setParameter('folderid', $folderId);

        /** @var Result $result */
        $result = $queryBuilder->execute();

        if ($mediaId = $result->fetchOne()) {
            return (string)$mediaId;
        }

        throw $this->getNotFoundException($fileInformation);
    }

    private function getNotFoundException(
        MediaFileInformationInterface $fileInformation
    ): MediaNotFoundByFileInformationException {
        return new MediaNotFoundByFileInformationException(
            sprintf(
                "Media '%s' not found in folder '%s'",
                $fileInformation->getFileName(),
                $fileInformation->getFolderName()
            )
        );
    }
}
