<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\MediaLibrary\Media\Repository;

use OxidEsales\MediaLibrary\Media\DataType\MediaInterface;

/**
 * Folders can be nested, the parent of a folder is the folder its folder id points to.
 */
interface FolderPathRepositoryInterface
{
    /**
     * The folder and its parent folders, starting with the topmost one. Empty for the root folder.
     * A missing parent folder ends the chain.
     *
     * @return array<MediaInterface>
     */
    public function getFolderChain(string $folderId): array;

    /**
     * The path of the folder relative to the media directory, e.g. "folder/subfolder". Empty for the root folder.
     */
    public function getFolderPath(string $folderId): string;

    /**
     * The id of the folder with the path relative to the media directory, an empty string for the root folder.
     * Null if there is no such folder.
     */
    public function getFolderIdByPath(string $folderPath): ?string;
}
