/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

export const MoveDialogInterface = Symbol('MoveDialogInterface');

export interface MoveDialogInterface {
    /**
     * Asks for the folder to move the files to and moves them there.
     * Resolves to whether at least one file was moved.
     */
    open(fileItems: HTMLElement[], currentFolderId: string): Promise<boolean>;
}
