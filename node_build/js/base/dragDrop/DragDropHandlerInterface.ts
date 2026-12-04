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
     * Moves the files into the folder one after the other and removes the moved ones from the list.
     * An empty folder id is the root folder. Resolves to whether at least one file was moved.
     */
    moveFilesToFolder(fileItems: HTMLElement[], folderId: string): Promise<boolean>;
}
