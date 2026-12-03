/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

export type Folder = {
    id: string;
    name: string;
    /** An empty string for a folder in the root folder. */
    parentId: string;
};
