/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

export const DragDropHandlerInterface = Symbol('DragDropHandlerInterface');

export interface DragDropHandlerInterface {
    /**
     * Makes a file draggable, or a folder a drop target for files.
     * Dropping a selected file moves all selected files.
     */
    makeMovable(item: HTMLElement): void;

    /**
     * Moves the file into the folder and removes it from the list on success.
     * A folder item with an empty id is the root folder.
     */
    moveFile(fileItem: HTMLElement, folderItem: HTMLElement): Promise<void>;
}
