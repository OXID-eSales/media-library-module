<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Media\Repository;

use Doctrine\DBAL\ForwardCompatibility\Result;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use Symfony\Component\Filesystem\Path;

readonly class FolderPathRepository implements FolderPathRepositoryInterface
{
    public function __construct(
        private QueryBuilderFactoryInterface $queryBuilderFactory,
        private MediaFactoryInterface $mediaFactory,
    ) {
    }

    public function getFolderChain(string $folderId): array
    {
        $folderRows = [];
        while ($folderId !== '' && !isset($folderRows[$folderId])) {
            $folderRow = $this->getFolderRow($folderId);
            if ($folderRow === null) {
                break;
            }

            $folderRows[$folderId] = $folderRow;
            $folderId = (string)$folderRow['DDFOLDERID'];
        }

        $chain = [];
        $parentPath = '';
        foreach (array_reverse($folderRows) as $folderRow) {
            $folder = $this->mediaFactory->fromDatabaseArray([...$folderRow, 'FOLDERNAME' => $parentPath]);
            $chain[] = $folder;
            $parentPath = $folder->getPath();
        }

        return $chain;
    }

    public function getFolderPath(string $folderId): string
    {
        $chain = $this->getFolderChain($folderId);

        return $chain ? end($chain)->getPath() : '';
    }

    public function getFolderIdByPath(string $folderPath): ?string
    {
        $folderId = '';
        foreach (explode('/', Path::canonicalize($folderPath)) as $folderName) {
            if ($folderName === '') {
                continue;
            }

            $queryBuilder = $this->queryBuilderFactory->create();
            $queryBuilder
                ->select('OXID')
                ->from('ddmedia')
                ->where('DDFILENAME = :DDFILENAME')
                ->andWhere('DDFOLDERID = :DDFOLDERID')
                ->setMaxResults(1)
                ->setParameters([
                    'DDFILENAME' => $folderName,
                    'DDFOLDERID' => $folderId,
                ]);

            /** @var Result $result */
            $result = $queryBuilder->execute();
            $foundFolderId = $result->fetchOne();
            if ($foundFolderId === false) {
                return null;
            }

            $folderId = (string)$foundFolderId;
        }

        return $folderId;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getFolderRow(string $folderId): ?array
    {
        $queryBuilder = $this->queryBuilderFactory->create();
        $queryBuilder
            ->select('*')
            ->from('ddmedia')
            ->where('OXID = :OXID')
            ->setParameter('OXID', $folderId);

        /** @var Result $result */
        $result = $queryBuilder->execute();
        $folderRow = $result->fetchAssociative();

        return $folderRow ?: null;
    }
}
