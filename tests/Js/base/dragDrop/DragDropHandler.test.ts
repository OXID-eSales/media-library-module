/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

import 'jquery-ui/dist/jquery-ui.js';
import {afterEach, describe, expect, it, vi} from 'vitest';
import DragDropHandler from '../../../../node_build/js/base/dragDrop/DragDropHandler.ts';
import {DragDropHandlerInterface} from '../../../../node_build/js/base/dragDrop/DragDropHandlerInterface.ts';
import DataStore from '../../../../node_build/js/base/dataStore/DataStore.ts';
import {DataStoreInterface} from '../../../../node_build/js/base/dataStore/DataStoreInterface.ts';
import {MediaRequestInterface} from '../../../../node_build/js/base/media/MediaRequestInterface.ts';
import {InteractionInterface} from '../../../../node_build/js/base/interaction/InteractionInterface.ts';
import {LanguageInterface} from '../../../../node_build/js/base/language/LanguageInterface.ts';
import type {MediaActionResult} from '../../../../node_build/js/base/media/types/MediaActionResult.ts';
import {InterfaceMock} from '../InterfaceMock.ts';

describe('DragDropHandler', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    describe('makeMovable', () => {
        it('should make a file draggable', () => {
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'});
            const sut = getSut({store});

            sut.makeMovable(fileItem);

            expect(fileItem.classList.contains('ui-draggable')).toBe(true);
            expect(fileItem.classList.contains('ui-droppable')).toBe(false);
        });

        it('should make a folder a drop target', () => {
            const store = new DataStore();
            const folderItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'directory'});
            const sut = getSut({store});

            sut.makeMovable(folderItem);

            expect(folderItem.classList.contains('ui-droppable')).toBe(true);
            expect(folderItem.classList.contains('ui-draggable')).toBe(false);
        });
    });

    describe('dropping on a folder', () => {
        it('should move only the dropped file when it is not selected', async () => {
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'});
            const selectedItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'}, true);
            const folderItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'directory'});
            const mediaRequestSpy = prepareMediaRequestMock();

            getSut({store, mediaRequest: mediaRequestSpy}).makeMovable(folderItem);
            dropOn(folderItem, fileItem);

            await vi.waitFor(() => expect(fileItem.isConnected).toBe(false));
            expect(mediaRequestSpy.moveFile).toHaveBeenCalledOnce();
            expect(selectedItem.isConnected).toBe(true);
        });

        it('should move all selected files when a selected file is dropped', async () => {
            const folderId = crypto.randomUUID();
            const firstId = crypto.randomUUID();
            const secondId = crypto.randomUUID();
            const store = new DataStore();
            const firstItem = prepareItem(store, {id: firstId, filetype: 'image/jpeg'}, true);
            const secondItem = prepareItem(store, {id: secondId, filetype: 'image/png'}, true);
            const notSelectedItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/png'});
            const folderItem = prepareItem(store, {id: folderId, filetype: 'directory'});
            const mediaRequestSpy = prepareMediaRequestMock();

            getSut({store, mediaRequest: mediaRequestSpy}).makeMovable(folderItem);
            dropOn(folderItem, secondItem);

            await vi.waitFor(() => expect(secondItem.isConnected).toBe(false));
            expect(firstItem.isConnected).toBe(false);
            expect(notSelectedItem.isConnected).toBe(true);
            expect(mediaRequestSpy.moveFile).toHaveBeenCalledTimes(2);
            expect(mediaRequestSpy.moveFile).toHaveBeenCalledWith(firstId, folderId);
            expect(mediaRequestSpy.moveFile).toHaveBeenCalledWith(secondId, folderId);
        });

        it('should not move selected folders with the selected files', async () => {
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'}, true);
            const selectedFolderItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'directory'}, true);
            const folderItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'directory'});
            const mediaRequestSpy = prepareMediaRequestMock();

            getSut({store, mediaRequest: mediaRequestSpy}).makeMovable(folderItem);
            dropOn(folderItem, fileItem);

            await vi.waitFor(() => expect(fileItem.isConnected).toBe(false));
            expect(mediaRequestSpy.moveFile).toHaveBeenCalledOnce();
            expect(selectedFolderItem.isConnected).toBe(true);
        });

        it('should move the file to the root folder when dropped on the parent folder item', async () => {
            const fileId = crypto.randomUUID();
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: fileId, filetype: 'image/jpeg'});
            const parentFolderItem = prepareItem(store, {id: '', filetype: 'directory'});
            const mediaRequestSpy = prepareMediaRequestMock();

            getSut({store, mediaRequest: mediaRequestSpy}).makeMovable(parentFolderItem);
            dropOn(parentFolderItem, fileItem);

            await vi.waitFor(() => expect(fileItem.isConnected).toBe(false));
            expect(mediaRequestSpy.moveFile).toHaveBeenCalledWith(fileId, '');
        });

        it('should not send a request when the folder item has no id', async () => {
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'});
            const folderItem = prepareItem(store, {filetype: 'directory'});
            const mediaRequestSpy = prepareMediaRequestMock();

            getSut({store, mediaRequest: mediaRequestSpy}).makeMovable(folderItem);
            dropOn(folderItem, fileItem);

            expect(mediaRequestSpy.moveFile).not.toHaveBeenCalled();
            expect(fileItem.isConnected).toBe(true);
        });
    });

    describe('moveFilesToFolder', () => {
        it('should move all files into the folder and remove them from the list', async () => {
            const folderId = crypto.randomUUID();
            const firstId = crypto.randomUUID();
            const secondId = crypto.randomUUID();
            const store = new DataStore();
            const files = [
                prepareItem(store, {id: firstId, filetype: 'image/jpeg'}),
                prepareItem(store, {id: secondId, filetype: 'image/png'}),
            ];
            const mediaRequestSpy = prepareMediaRequestMock();
            const sut = getSut({store, mediaRequest: mediaRequestSpy});

            const moved = await sut.moveFilesToFolder(files, folderId);

            expect(moved).toBe(true);
            expect(mediaRequestSpy.moveFile).toHaveBeenNthCalledWith(1, firstId, folderId);
            expect(mediaRequestSpy.moveFile).toHaveBeenNthCalledWith(2, secondId, folderId);
            expect(files.some(file => file.isConnected)).toBe(false);
        });

        it('should move the files to the root folder for an empty folder id', async () => {
            const fileId = crypto.randomUUID();
            const store = new DataStore();
            const mediaRequestSpy = prepareMediaRequestMock();
            const sut = getSut({store, mediaRequest: mediaRequestSpy});

            await sut.moveFilesToFolder([prepareItem(store, {id: fileId, filetype: 'image/jpeg'})], '');

            expect(mediaRequestSpy.moveFile).toHaveBeenCalledWith(fileId, '');
        });

        it('should show the error the shop sent when the file was not moved', async () => {
            const msg = crypto.randomUUID();
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'});
            const interactionSpy = InterfaceMock<InteractionInterface>();
            const sut = getSut({
                store,
                mediaRequest: prepareMediaRequestMock({result: {success: false, msg}}),
                interaction: interactionSpy,
            });

            await sut.moveFilesToFolder([fileItem], crypto.randomUUID());

            expect(interactionSpy.alert).toHaveBeenCalledWith(`[${msg}]`);
            expect(fileItem.isConnected).toBe(true);
        });

        it('should keep the file in the list when the request fails', async () => {
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'});
            const mediaRequest = prepareMediaRequestMock();
            vi.mocked(mediaRequest.moveFile).mockRejectedValue(new Error(crypto.randomUUID()));
            const sut = getSut({store, mediaRequest});

            expect(await sut.moveFilesToFolder([fileItem], crypto.randomUUID())).toBe(false);
            expect(fileItem.isConnected).toBe(true);
        });

        it('should not send a request for a file without id', async () => {
            const store = new DataStore();
            const mediaRequestSpy = prepareMediaRequestMock();
            const sut = getSut({store, mediaRequest: mediaRequestSpy});

            const moved = await sut.moveFilesToFolder([prepareItem(store, {filetype: 'image/jpeg'})], crypto.randomUUID());

            expect(mediaRequestSpy.moveFile).not.toHaveBeenCalled();
            expect(moved).toBe(false);
        });

        it('should resolve to false when no file was moved', async () => {
            const store = new DataStore();
            const fileItem = prepareItem(store, {id: crypto.randomUUID(), filetype: 'image/jpeg'});
            const sut = getSut({
                store,
                mediaRequest: prepareMediaRequestMock({result: {success: false, msg: ''}}),
            });

            expect(await sut.moveFilesToFolder([fileItem], crypto.randomUUID())).toBe(false);
            expect(fileItem.isConnected).toBe(true);
        });
    });

    /**
     * A media item in its list column, like uiRenderer.addMediaItem() creates it.
     */
    const prepareItem = (
        store: DataStoreInterface,
        data: {id?: string; filetype: string},
        selected = false,
    ): HTMLElement => {
        const column = document.createElement('div');
        column.className = 'dd-media-col';
        const item = document.createElement('a');
        item.className = selected ? 'dd-media-item active' : 'dd-media-item';
        column.append(item);
        document.body.append(column);

        store.setMultiple(item, data);

        return item;
    };

    /**
     * Calls the drop handler of the target like jQuery UI does when an item is dropped on it.
     */
    const dropOn = (target: HTMLElement, item: HTMLElement): void => {
        const drop = $(target).droppable('option', 'drop') as (event: unknown, ui: {draggable: JQuery}) => void;
        drop($.Event('drop'), {draggable: $(item)});
    };

    const prepareMediaRequestMock = ({
        result = {success: true, msg: ''},
    }: {
        result?: MediaActionResult;
    } = {}): MediaRequestInterface => InterfaceMock<MediaRequestInterface>({
        moveFile: vi.fn().mockResolvedValue(result),
    });

    const getSut = ({
        store = new DataStore(),
        mediaRequest = prepareMediaRequestMock(),
        interaction = InterfaceMock<InteractionInterface>(),
        language = InterfaceMock<LanguageInterface>({translate: (key: string) => `[${key}]`}),
    }: {
        store?: DataStoreInterface;
        mediaRequest?: MediaRequestInterface;
        interaction?: InteractionInterface;
        language?: LanguageInterface;
    } = {}): DragDropHandlerInterface => new DragDropHandler(store, mediaRequest, interaction, language);
});
