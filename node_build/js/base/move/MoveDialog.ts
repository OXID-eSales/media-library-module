/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

import {inject, injectable} from 'tsyringe';
import {MoveDialogInterface} from './MoveDialogInterface.ts';
import {DialogInterface} from '../dialog/DialogInterface.ts';
import {DragDropHandlerInterface} from '../dragDrop/DragDropHandlerInterface.ts';
import {InteractionInterface} from '../interaction/InteractionInterface.ts';
import {LanguageInterface} from '../language/LanguageInterface.ts';
import {MediaRequestInterface} from '../media/MediaRequestInterface.ts';
import type {Folder} from '../media/types/Folder.ts';

/**
 * The shop identifies the root folder by an empty folder id.
 */
const ROOT_FOLDER_ID = '';

@injectable()
export default class MoveDialog implements MoveDialogInterface {
    constructor(
        @inject(DialogInterface) private readonly dialog: DialogInterface,
        @inject(DragDropHandlerInterface) private readonly dragDrop: DragDropHandlerInterface,
        @inject(InteractionInterface) private readonly interaction: InteractionInterface,
        @inject(LanguageInterface) private readonly language: LanguageInterface,
        @inject(MediaRequestInterface) private readonly mediaRequest: MediaRequestInterface,
    ) {}

    async open(fileItems: HTMLElement[], currentFolderId: string): Promise<boolean> {
        if (!fileItems.length) {
            return false;
        }

        let folders: Folder[];
        try {
            folders = await this.mediaRequest.getFolders();
        } catch {
            // MediaRequest logs the error.
            return false;
        }

        const targets = this.#getTargets(folders, currentFolderId);
        if (!targets.length) {
            this.interaction.alert(this.language.translate('DD_MEDIA_MOVE_NO_TARGET'));
            return false;
        }

        const folderSelect = this.#createFolderSelect(targets);

        return new Promise<boolean>((resolve) => {
            let moving = false;
            const modalEl = this.dialog.open({
                message: this.#createBody(folderSelect),
                title: this.language.translate('DD_MEDIA_MOVE_TITLE'),
                buttons: [
                    {html: this.#button('btn-outline-primary', 'DD_CANCEL', true)},
                    {
                        html: this.#button('btn-primary dd-media-move-confirm', 'DD_MEDIA_MOVE_FILE_BTN'),
                        action: (modalEl) => {
                            moving = true;
                            this.dialog.close(modalEl);
                            void this.#moveFiles(fileItems, folderSelect.value).then(resolve);
                        },
                    },
                ],
                size: 'sm',
                css: 'dd-modal-confirm dd-media-move-dialog',
            });

            modalEl.addEventListener('hidden.bs.modal', () => {
                if (!moving) {
                    resolve(false);
                }
            });
        });
    }

    /**
     * The root folder and all folders, without the one the files are in.
     */
    #getTargets(folders: Folder[], currentFolderId: string): Folder[] {
        const root: Folder = {id: ROOT_FOLDER_ID, name: this.language.translate('DD_MEDIA_BREADCRUMB_ROOT')};

        return [root, ...folders].filter(folder => folder.id !== currentFolderId);
    }

    async #moveFiles(fileItems: HTMLElement[], folderId: string): Promise<boolean> {
        let moved = false;
        for (const fileItem of fileItems) {
            moved = await this.dragDrop.moveFile(fileItem, folderId) || moved;
        }

        return moved;
    }

    #createFolderSelect(targets: Folder[]): HTMLSelectElement {
        const select = document.createElement('select');
        select.name = 'targetFolder';
        select.className = 'form-select';
        targets.forEach(({id, name}) => select.add(new Option(name, id)));

        return select;
    }

    #createBody(folderSelect: HTMLSelectElement): HTMLElement {
        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = this.language.translate('DD_MEDIA_MOVE_TO');

        const body = document.createElement('div');
        body.append(label, folderSelect);

        return body;
    }

    #button(css: string, translationKey: string, dismiss = false): string {
        const dismissAttribute = dismiss ? ' data-bs-dismiss="modal"' : '';

        return `<button type="button" class="btn ${css}"${dismissAttribute}>${this.language.translate(translationKey)}</button>`;
    }
}
