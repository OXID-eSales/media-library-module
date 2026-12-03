/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

import {afterEach, describe, expect, it, vi} from 'vitest';
import MoveDialog from '../../../../node_build/js/base/move/MoveDialog.ts';
import {MoveDialogInterface} from '../../../../node_build/js/base/move/MoveDialogInterface.ts';
import {DialogInterface} from '../../../../node_build/js/base/dialog/DialogInterface.ts';
import {DragDropHandlerInterface} from '../../../../node_build/js/base/dragDrop/DragDropHandlerInterface.ts';
import {InteractionInterface} from '../../../../node_build/js/base/interaction/InteractionInterface.ts';
import {LanguageInterface} from '../../../../node_build/js/base/language/LanguageInterface.ts';
import {MediaRequestInterface} from '../../../../node_build/js/base/media/MediaRequestInterface.ts';
import type {Folder} from '../../../../node_build/js/base/media/types/Folder.ts';
import DialogFake from '../dialog/DialogFake.ts';
import {InterfaceMock} from '../InterfaceMock.ts';

describe('MoveDialog', () => {
    afterEach(() => {
        document.body.replaceChildren();
    });

    it('should show the root folder and the folders as a tree', async () => {
        const top = prepareFolder();
        const sub = prepareFolder(top.id);
        const otherTop = prepareFolder();
        const dialog = new DialogFake();
        const sut = getSut({dialog, mediaRequest: prepareMediaRequestMock([top, sub, otherTop])});

        void sut.open([document.createElement('a')], otherTop.id);
        await vi.waitFor(() => expect(dialog.element).toBeDefined());

        expect(getTree(dialog)).toEqual([
            {value: '', text: '[DD_MEDIA_BREADCRUMB_ROOT]', depth: 0, disabled: false},
            {value: top.id, text: top.name, depth: 1, disabled: false},
            {value: sub.id, text: sub.name, depth: 2, disabled: false},
            {value: otherTop.id, text: otherTop.name, depth: 1, disabled: true},
        ]);
    });

    it('should show a folder with an unknown parent folder on the top level', async () => {
        const orphan = prepareFolder(crypto.randomUUID());
        const dialog = new DialogFake();
        const sut = getSut({dialog, mediaRequest: prepareMediaRequestMock([orphan])});

        void sut.open([document.createElement('a')], '');
        await vi.waitFor(() => expect(dialog.element).toBeDefined());

        expect(getTree(dialog)).toEqual([
            {value: '', text: '[DD_MEDIA_BREADCRUMB_ROOT]', depth: 0, disabled: true},
            {value: orphan.id, text: orphan.name, depth: 1, disabled: false},
        ]);
    });

    it('should enable the move button once a folder is chosen', async () => {
        const dialog = new DialogFake();
        const sut = getSut({dialog, mediaRequest: prepareMediaRequestMock([prepareFolder()])});

        void sut.open([document.createElement('a')], '');
        await vi.waitFor(() => expect(dialog.element).toBeDefined());
        const moveButton = dialog.findButton('[DD_MEDIA_MOVE_FILE_BTN]') as HTMLButtonElement;

        expect(moveButton.disabled).toBe(true);
        chooseFolder(dialog, getTree(dialog)[1]!.value);
        expect(moveButton.disabled).toBe(false);
    });

    it('should move all files to the chosen folder', async () => {
        const top = prepareFolder();
        const target = prepareFolder(top.id);
        const files = [document.createElement('a'), document.createElement('a')];
        const dialog = new DialogFake();
        const dragDropSpy = InterfaceMock<DragDropHandlerInterface>({moveFile: vi.fn().mockResolvedValue(true)});
        const sut = getSut({dialog, dragDrop: dragDropSpy, mediaRequest: prepareMediaRequestMock([top, target])});

        const result = sut.open(files, '');
        await vi.waitFor(() => expect(dialog.element).toBeDefined());
        chooseFolder(dialog, target.id);
        dialog.findButton('[DD_MEDIA_MOVE_FILE_BTN]').click();

        expect(await result).toBe(true);
        expect(dialog.isClosed()).toBe(true);
        expect(dragDropSpy.moveFile).toHaveBeenNthCalledWith(1, files[0], target.id);
        expect(dragDropSpy.moveFile).toHaveBeenNthCalledWith(2, files[1], target.id);
    });

    it('should move the files to the root folder', async () => {
        const current = prepareFolder();
        const file = document.createElement('a');
        const dialog = new DialogFake();
        const dragDropSpy = InterfaceMock<DragDropHandlerInterface>({moveFile: vi.fn().mockResolvedValue(true)});
        const sut = getSut({dialog, dragDrop: dragDropSpy, mediaRequest: prepareMediaRequestMock([current])});

        const result = sut.open([file], current.id);
        await vi.waitFor(() => expect(dialog.element).toBeDefined());
        chooseFolder(dialog, '');
        dialog.findButton('[DD_MEDIA_MOVE_FILE_BTN]').click();

        expect(await result).toBe(true);
        expect(dragDropSpy.moveFile).toHaveBeenCalledWith(file, '');
    });

    it('should report no move when no file was moved', async () => {
        const dialog = new DialogFake();
        const dragDrop = InterfaceMock<DragDropHandlerInterface>({moveFile: vi.fn().mockResolvedValue(false)});
        const sut = getSut({dialog, dragDrop, mediaRequest: prepareMediaRequestMock([prepareFolder()])});

        const result = sut.open([document.createElement('a')], '');
        await vi.waitFor(() => expect(dialog.element).toBeDefined());
        chooseFolder(dialog, getTree(dialog)[1]!.value);
        dialog.findButton('[DD_MEDIA_MOVE_FILE_BTN]').click();

        expect(await result).toBe(false);
    });

    it('should tell the user when there is no folder to move to', async () => {
        const interactionSpy = InterfaceMock<InteractionInterface>();
        const dialogSpy = InterfaceMock<DialogInterface>();
        const sut = getSut({dialog: dialogSpy, interaction: interactionSpy, mediaRequest: prepareMediaRequestMock([])});

        expect(await sut.open([document.createElement('a')], '')).toBe(false);
        expect(interactionSpy.alert).toHaveBeenCalledWith('[DD_MEDIA_MOVE_NO_TARGET]');
        expect(dialogSpy.open).not.toHaveBeenCalled();
    });

    it('should not open the dialog without files', async () => {
        const mediaRequestSpy = prepareMediaRequestMock([prepareFolder()]);
        const sut = getSut({mediaRequest: mediaRequestSpy});

        expect(await sut.open([], '')).toBe(false);
        expect(mediaRequestSpy.getFolders).not.toHaveBeenCalled();
    });

    it('should not open the dialog when the folders can not be loaded', async () => {
        const dialogSpy = InterfaceMock<DialogInterface>();
        const mediaRequest = InterfaceMock<MediaRequestInterface>({
            getFolders: vi.fn().mockRejectedValue(new Error(crypto.randomUUID())),
        });
        const sut = getSut({dialog: dialogSpy, mediaRequest});

        expect(await sut.open([document.createElement('a')], '')).toBe(false);
        expect(dialogSpy.open).not.toHaveBeenCalled();
    });

    const prepareFolder = (parentId = ''): Folder => ({id: crypto.randomUUID(), name: crypto.randomUUID(), parentId});

    const prepareMediaRequestMock = (folders: Folder[]): MediaRequestInterface => InterfaceMock<MediaRequestInterface>({
        getFolders: vi.fn().mockResolvedValue(folders),
    });

    /**
     * The folder radio buttons in document order, the depth is the number of folder lists around them.
     */
    const getTree = (dialog: DialogFake): {value: string; text: string; depth: number; disabled: boolean}[] =>
        Array.from(dialog.element.querySelectorAll<HTMLInputElement>('input[type=radio]')).map(radio => {
            let depth = -1;
            for (let list = radio.closest('ul'); list; list = list.parentElement?.closest('ul') ?? null) {
                depth++;
            }

            return {
                value: radio.value,
                text: radio.closest('label')?.textContent?.trim() ?? '',
                depth,
                disabled: radio.disabled,
            };
        });

    /**
     * Browsers only send the change event of a radio button in the document.
     */
    const chooseFolder = (dialog: DialogFake, folderId: string): void => {
        document.body.append(dialog.element);
        const radio = Array.from(dialog.element.querySelectorAll<HTMLInputElement>('input[type=radio]'))
            .find(({value}) => value === folderId);
        if (!radio) {
            throw new Error(`No folder with id "${folderId}"`);
        }
        radio.click();
    };

    const getSut = ({
        dialog = new DialogFake(),
        dragDrop = InterfaceMock<DragDropHandlerInterface>(),
        interaction = InterfaceMock<InteractionInterface>(),
        language = InterfaceMock<LanguageInterface>({translate: (key: string) => `[${key}]`}),
        mediaRequest = prepareMediaRequestMock([]),
    }: {
        dialog?: DialogInterface;
        dragDrop?: DragDropHandlerInterface;
        interaction?: InteractionInterface;
        language?: LanguageInterface;
        mediaRequest?: MediaRequestInterface;
    } = {}): MoveDialogInterface => new MoveDialog(dialog, dragDrop, interaction, language, mediaRequest);
});
