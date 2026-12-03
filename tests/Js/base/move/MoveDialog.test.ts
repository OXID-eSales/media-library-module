/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

import {describe, expect, it, vi} from 'vitest';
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
    it('should offer the root folder and all other folders, but not the current one', async () => {
        const current = prepareFolder();
        const other = prepareFolder();
        const dialog = new DialogFake();
        const sut = getSut({dialog, mediaRequest: prepareMediaRequestMock([current, other])});

        void sut.open([document.createElement('a')], current.id);
        await vi.waitFor(() => expect(dialog.element).toBeDefined());

        expect(getOptions(dialog)).toEqual([
            {value: '', text: '[DD_MEDIA_BREADCRUMB_ROOT]'},
            {value: other.id, text: other.name},
        ]);
    });

    it('should not offer the root folder for files in the root folder', async () => {
        const folder = prepareFolder();
        const dialog = new DialogFake();
        const sut = getSut({dialog, mediaRequest: prepareMediaRequestMock([folder])});

        void sut.open([document.createElement('a')], '');
        await vi.waitFor(() => expect(dialog.element).toBeDefined());

        expect(getOptions(dialog)).toEqual([{value: folder.id, text: folder.name}]);
    });

    it('should move all files to the selected folder', async () => {
        const target = prepareFolder();
        const files = [document.createElement('a'), document.createElement('a')];
        const dialog = new DialogFake();
        const dragDropSpy = InterfaceMock<DragDropHandlerInterface>({moveFile: vi.fn().mockResolvedValue(true)});
        const sut = getSut({dialog, dragDrop: dragDropSpy, mediaRequest: prepareMediaRequestMock([target])});

        const result = sut.open(files, '');
        await vi.waitFor(() => expect(dialog.element).toBeDefined());
        dialog.findButton('[DD_MEDIA_MOVE_FILE_BTN]').click();

        expect(await result).toBe(true);
        expect(dialog.isClosed()).toBe(true);
        expect(dragDropSpy.moveFile).toHaveBeenNthCalledWith(1, files[0], target.id);
        expect(dragDropSpy.moveFile).toHaveBeenNthCalledWith(2, files[1], target.id);
    });

    it('should report no move when no file was moved', async () => {
        const dialog = new DialogFake();
        const dragDrop = InterfaceMock<DragDropHandlerInterface>({moveFile: vi.fn().mockResolvedValue(false)});
        const sut = getSut({dialog, dragDrop, mediaRequest: prepareMediaRequestMock([prepareFolder()])});

        const result = sut.open([document.createElement('a')], '');
        await vi.waitFor(() => expect(dialog.element).toBeDefined());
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

    const prepareFolder = (): Folder => ({id: crypto.randomUUID(), name: crypto.randomUUID()});

    const prepareMediaRequestMock = (folders: Folder[]): MediaRequestInterface => InterfaceMock<MediaRequestInterface>({
        getFolders: vi.fn().mockResolvedValue(folders),
    });

    const getOptions = (dialog: DialogFake): {value: string; text: string}[] =>
        Array.from(dialog.element.querySelectorAll('option')).map(({value, text}) => ({value, text}));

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
