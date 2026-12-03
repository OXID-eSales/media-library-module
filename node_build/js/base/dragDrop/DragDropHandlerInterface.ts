/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

export const DragDropHandlerInterface = Symbol('DragDropHandlerInterface');

export interface DragDropHandlerInterface {
    /**
     * Makes a file draggable, or a folder a drop target for files.
     */
    makeMovable(item: HTMLElement): void;

    /**
     * Makes the element a drop target that moves dropped files to the parent folder.
     * An empty parent folder id is the root folder.
     */
    makeParentFolderDropTarget(target: HTMLElement, parentFolderId: string): void;

    /**
     * Moves the file into the folder and removes it from the list on success.
     * An empty folder id is the root folder. Resolves to whether the file was moved.
     */
    moveFile(fileItem: HTMLElement, folderId: string): Promise<boolean>;
}
