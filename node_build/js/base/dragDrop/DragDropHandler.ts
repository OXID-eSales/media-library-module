/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

import {inject, injectable} from 'tsyringe';
import {DragDropHandlerInterface} from './DragDropHandlerInterface.ts';
import {DataStoreInterface} from '../dataStore/DataStoreInterface.ts';
import {MediaRequestInterface} from '../media/MediaRequestInterface.ts';
import {InteractionInterface} from '../interaction/InteractionInterface.ts';
import {LanguageInterface} from '../language/LanguageInterface.ts';

/**
 * Uses the jQuery UI draggable and droppable widgets, jQuery and jQuery UI are loaded as globals.
 * A drop target gets the jQuery UI default classes ui-droppable-active and ui-droppable-hover while a file is dragged.
 */
@injectable()
export default class DragDropHandler implements DragDropHandlerInterface {
    constructor(
        @inject(DataStoreInterface) private readonly store: DataStoreInterface,
        @inject(MediaRequestInterface) private readonly mediaRequest: MediaRequestInterface,
        @inject(InteractionInterface) private readonly interaction: InteractionInterface,
        @inject(LanguageInterface) private readonly language: LanguageInterface,
    ) {}

    makeMovable(item: HTMLElement): void {
        if (this.store.get(item, 'filetype') === 'directory') {
            this.#makeDropTarget(item);
        } else {
            this.#makeDraggable(item);
        }
    }

    /**
     * One after the other, so the shop can give each file a unique name in the folder.
     */
    async moveFilesToFolder(fileItems: HTMLElement[], folderId: string): Promise<boolean> {
        let moved = false;
        for (const fileItem of fileItems) {
            moved = await this.#moveFileToFolder(fileItem, folderId) || moved;
        }

        return moved;
    }

    async #moveFileToFolder(fileItem: HTMLElement, folderId: string): Promise<boolean> {
        const fileId = this.store.get(fileItem, 'id');
        if (!fileId) {
            return false;
        }

        try {
            const result = await this.mediaRequest.moveFile(fileId, folderId);
            if (result.success) {
                fileItem.parentElement?.remove();
                return true;
            }
            if (result.msg) {
                this.interaction.alert(this.language.translate(result.msg));
            }
        } catch {
            // MediaRequest logs the error.
        }

        return false;
    }

    #makeDraggable(item: HTMLElement): void {
        $(item).draggable({
            revert: 'invalid',
            helper: (event: JQueryEventObject): HTMLElement => this.#createDragHelper(event),
            zIndex: 100,
            opacity: 0.70,
            start: (_event, ui) => {
                ui.helper[0].classList.add('ui-draggable-helper');
            },
        });
    }

    #makeDropTarget(folderItem: HTMLElement): void {
        $(folderItem).droppable({
            drop: (_event, ui) => {
                const fileItem = ui.draggable[0];
                const folderId = this.store.get(folderItem, 'id');
                if (fileItem && folderId !== undefined) {
                    void this.moveFilesToFolder(this.#getFilesToMove(fileItem), folderId);
                }
            },
        });
    }

    /**
     * A dragged file which is part of the selection takes all selected files with it, folders can't be moved.
     */
    #getFilesToMove(fileItem: HTMLElement): HTMLElement[] {
        if (!fileItem.classList.contains('active')) {
            return [fileItem];
        }

        const list = fileItem.closest('.dd-media-list-items') ?? document;

        return [...list.querySelectorAll<HTMLElement>('.dd-media-item.active')]
            .filter(item => this.store.get(item, 'filetype') !== 'directory');
    }

    /**
     * Drags a copy of the item with the same size, so the item stays in the list until it is moved.
     */
    #createDragHelper(event: JQueryEventObject): HTMLElement {
        const target = event.target as HTMLElement;
        const original = target.closest<HTMLElement>('.ui-draggable') ?? target;
        const clone = original.cloneNode(true) as HTMLElement;

        const rect = original.getBoundingClientRect();
        clone.style.width = rect.width + 'px';
        clone.style.height = rect.height + 'px';

        return clone;
    }
}
