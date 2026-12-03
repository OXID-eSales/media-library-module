<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\MediaLibrary\Service;

use OxidEsales\MediaLibrary\Media\DataType\Media as MediaDataType;
use OxidEsales\MediaLibrary\Media\Exception\MediaNotFoundException;

/**
 * @todo-medium move to relevant domain
 */
interface FolderServiceInterface
{
    /**
     * Creates the folder in the parent folder, an empty parent folder id creates it in the root folder.
     *
     * @throws MediaNotFoundException
     */
    public function createCustomDir(string $folderName, string $parentFolderId = ''): MediaDataType;
}
