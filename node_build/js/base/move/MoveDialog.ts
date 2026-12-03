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

        if (!this.#hasTarget(folders, currentFolderId)) {
            this.interaction.alert(this.language.translate('DD_MEDIA_MOVE_NO_TARGET'));
            return false;
        }

        const folderTree = this.#createFolderTree(folders, currentFolderId);

        return new Promise<boolean>((resolve) => {
            let moving = false;
            const modalEl = this.dialog.open({
                message: this.#createBody(folderTree),
                title: this.language.translate('DD_MEDIA_MOVE_TITLE'),
                buttons: [
                    {html: this.#button('btn-outline-primary', 'DD_CANCEL', ' data-bs-dismiss="modal"')},
                    {
                        html: this.#button('btn-primary dd-media-move-confirm', 'DD_MEDIA_MOVE_FILE_BTN', ' disabled'),
                        action: (modalEl) => {
                            const target = folderTree.querySelector<HTMLInputElement>('input:checked');
                            if (!target) {
                                return;
                            }

                            moving = true;
                            this.dialog.close(modalEl);
                            void this.#moveFiles(fileItems, target.value).then(resolve);
                        },
                    },
                ],
                css: 'dd-modal-confirm dd-media-move-dialog',
            });

            const moveButton = modalEl.querySelector<HTMLButtonElement>('.dd-media-move-confirm');
            folderTree.addEventListener('change', () => {
                if (moveButton) {
                    moveButton.disabled = false;
                }
            });

            modalEl.addEventListener('hidden.bs.modal', () => {
                if (!moving) {
                    resolve(false);
                }
            });
        });
    }

    /**
     * Files in a folder can always go to the root folder, files in the root folder need another folder.
     */
    #hasTarget(folders: Folder[], currentFolderId: string): boolean {
        return currentFolderId !== ROOT_FOLDER_ID || folders.length > 0;
    }

    async #moveFiles(fileItems: HTMLElement[], folderId: string): Promise<boolean> {
        let moved = false;
        for (const fileItem of fileItems) {
            moved = await this.dragDrop.moveFile(fileItem, folderId) || moved;
        }

        return moved;
    }

    /**
     * The root folder with all folders below it. A folder with an unknown parent folder is shown in the root folder.
     * The folder the files are in can not be chosen.
     */
    #createFolderTree(folders: Folder[], currentFolderId: string): HTMLUListElement {
        const folderIds = new Set(folders.map(({id}) => id));
        const subfolders = new Map<string, Folder[]>();
        folders.forEach((folder) => {
            const parentId = folderIds.has(folder.parentId) ? folder.parentId : ROOT_FOLDER_ID;
            subfolders.set(parentId, [...(subfolders.get(parentId) ?? []), folder]);
        });

        const root: Folder = {
            id: ROOT_FOLDER_ID,
            name: this.language.translate('DD_MEDIA_BREADCRUMB_ROOT'),
            parentId: ROOT_FOLDER_ID,
        };
        const tree = this.#createList();
        tree.classList.add('dd-media-folder-tree');
        tree.append(this.#createNode(root, subfolders, currentFolderId));

        return tree;
    }

    #createNode(folder: Folder, subfolders: Map<string, Folder[]>, currentFolderId: string): HTMLLIElement {
        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'targetFolder';
        radio.className = 'form-check-input';
        radio.value = folder.id;
        radio.disabled = folder.id === currentFolderId;

        const icon = document.createElement('i');
        icon.className = 'bi bi-folder-fill';

        const label = document.createElement('label');
        label.className = 'form-check';
        label.append(radio, ' ', icon, ' ', folder.name);

        const node = document.createElement('li');
        node.append(label);

        const children = subfolders.get(folder.id) ?? [];
        if (children.length) {
            const list = this.#createList();
            children.forEach(child => list.append(this.#createNode(child, subfolders, currentFolderId)));
            node.append(list);
        }

        return node;
    }

    #createList(): HTMLUListElement {
        const list = document.createElement('ul');
        list.className = 'list-unstyled';

        return list;
    }

    #createBody(folderTree: HTMLUListElement): HTMLElement {
        const legend = document.createElement('legend');
        legend.className = 'form-label fs-6';
        legend.textContent = this.language.translate('DD_MEDIA_MOVE_TO');

        const body = document.createElement('fieldset');
        body.append(legend, folderTree);

        return body;
    }

    #button(css: string, translationKey: string, attributes = ''): string {
        return `<button type="button" class="btn ${css}"${attributes}>${this.language.translate(translationKey)}</button>`;
    }
}
