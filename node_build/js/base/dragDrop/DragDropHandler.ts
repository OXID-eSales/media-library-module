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
 * The shop identifies the root folder by an empty folder id.
 */
const ROOT_FOLDER_ID = '';

/**
 * Uses the jQuery UI draggable and droppable widgets, jQuery and jQuery UI are loaded as globals.
 * Drop targets are styled by the ui-droppable-active and ui-droppable-hover classes jQuery UI sets.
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

    makeRootFolderDropTarget(target: HTMLElement): void {
        $(target).droppable({
            // The target is smaller than the dragged item, so the mouse pointer decides about the drop.
            tolerance: 'pointer',
            drop: (_event, ui) => {
                const fileItem = ui.draggable[0];
                if (fileItem) {
                    void this.moveFile(fileItem, ROOT_FOLDER_ID);
                }
            },
        });
    }

    async moveFile(fileItem: HTMLElement, folderId: string): Promise<boolean> {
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
                if (fileItem && folderId) {
                    void this.moveFile(fileItem, folderId);
                }
            },
        });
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
