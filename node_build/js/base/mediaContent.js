/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

import Dropzone from "dropzone";
import {ddh} from './Ddh.ts';
import {DIContainer} from './DIContainer.ts';
import {MediaRequestInterface} from './media/MediaRequestInterface.ts';
import {SettingsInterface} from './settings/SettingsInterface.ts';
import {DataStoreInterface} from './dataStore/DataStoreInterface.ts';
import {DragDropHandlerInterface} from './dragDrop/DragDropHandlerInterface.ts';
import {MoveDialogInterface} from './move/MoveDialogInterface.ts';

export default class MediaContent {
    constructor(uiRenderer) {
        this.ui = uiRenderer;
    }

    get store() {
        return DIContainer.resolve(DataStoreInterface);
    }

    get dd() {
        return DIContainer.resolve(DragDropHandlerInterface);
    }

    get moveDialog() {
        return DIContainer.resolve(MoveDialogInterface);
    }

    get mediaRequest() {
        return DIContainer.resolve(MediaRequestInterface);
    }

    get settings() {
        return DIContainer.resolve(SettingsInterface);
    }

    loadMediaContent(dialog, folderId, tab) {
        this.mediaRequest.loadFiles(folderId, tab).then((html) => {
            if (!dialog) return;

            if (dialog.classList.contains('dd-media-wrapper')) {
                const content = dialog.querySelector('.dd-content');
                if (content) content.innerHTML = html;
            } else {
                const body = dialog.querySelector('.modal-body');
                if (body) body.innerHTML = html;
            }

            this._updateMediaState(dialog);
            this._initFolderActions(dialog, folderId);
            if (folderId) {
                this.ui.addParentFolderItem();
            }
            this._initRemoveAction(dialog);
            this._initRenameAction(dialog);
            this._initMoveAction(dialog);
            this._initItemClickHandlers(dialog);
            this._initDropzone(dialog);
            this._initSearch(dialog);
            this._loadMoreMediaContent(0);
        });
    }

    refreshMedia(id) {
        const media = document.querySelector('.dd-media');
        if (!media) {
            return;
        }

        let dialog = media.closest('.modal');
        const activeTab = document.querySelector('.dd-media-tabs .tab-pane.active');
        const tab = activeTab ? activeTab.id : null;
        const loader = '<div class="dd-dialog-loader"></div>';

        if (dialog) {
            const modalBody = dialog.querySelector('.modal-body');
            modalBody.innerHTML = loader;
        } else {
            dialog = document.querySelector('.dd-media-wrapper');
            const content = dialog.querySelector('.dd-content');
            content.innerHTML = loader;
        }

        this.loadMediaContent(dialog, id, tab);
    }

    _updateMediaState(dialog) {
        const mediaEl = dialog.querySelector('.dd-media');
        this.currentFolderId = mediaEl.dataset.folderid;
        this.settings.setResourceLink(mediaEl.dataset.medialink);

        const prefix = 'out/pictures/';
        const resourceLink = this.settings.getResourceLink();
        this.currentPath = resourceLink.substring(resourceLink.indexOf(prefix) + prefix.length);

        const actionEls = dialog.querySelectorAll('.dd-media-remove-action, .dd-media-move-action, .dd-media-rename-action');
        actionEls.forEach(el => el.disabled = true);
    }

    _initSearch(dialog) {
        const form = dialog.querySelector('.dd-media-search-form');
        form.addEventListener('submit', e => e.preventDefault());

        const input = form.querySelector('input');
        input.addEventListener('keyup', e => {
            const searchValue = e.target.value.toLowerCase();
            const items = dialog.querySelectorAll('.dd-media-list-items > .row > .dd-media-col');

            items.forEach(item => {
                const mediaItem = item.querySelector('.dd-media-item');
                if (mediaItem.classList.contains('dd-media-parent-item')) {
                    return;
                }
                const fileName = this.store.get(mediaItem, 'file') || '';
                const mediaId = this.store.get(mediaItem, 'id') || '';
                if (!searchValue || fileName.toLowerCase().includes(searchValue) || mediaId.toLowerCase().includes(searchValue)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    _initItemClickHandlers(dialog) {
        const multiple = this.store.get(dialog, 'multiple');
        const media = dialog.querySelector('.dd-media');
        media.addEventListener('click', (e) => {
            const target = e.target.closest('.dd-media-item');
            if (!target) {
                return;
            }
            e.preventDefault();

            if (target.closest('.dz-error')) {
                return;
            }

            if (target.classList.contains('dd-media-parent-item')) {
                this.refreshMedia();
                return;
            }

            if (multiple && (e.ctrlKey || e.metaKey)) {
                target.classList.toggle('active');
            } else {
                dialog.querySelectorAll('.dd-media-item.active').forEach(el => el.classList.remove('active'));
                target.classList.add('active');
            }

            let detailsItem;
            if (target.classList.contains('active')) {
                detailsItem = target;
            } else {
                detailsItem = dialog.querySelector('.dd-media-item.active');
            }

            if (detailsItem) {
                const itemData = this.store.getAll(detailsItem);
                itemData.url = this.settings.getResourceLink() + this.store.get(detailsItem, 'file');
                itemData.type = itemData.filetype;
                itemData.size = itemData.filesize;

                const thumb = detailsItem.querySelector('.dd-media-thumb');
                if (thumb) {
                    itemData.preview = thumb.getAttribute('src');
                }

                this.ui.showItemDetails(itemData, dialog);
            }

            const activeItems = dialog.querySelectorAll('.dd-media-list-items > .row > .dd-media-col > .active');
            if (!activeItems.length) {
                this.ui.showItemDetails(false, dialog);
                dialog.querySelectorAll('.dd-media-remove-action, .dd-media-move-action, .dd-media-rename-action')
                    .forEach(el => el.disabled = true);
            } else if (activeItems.length > 1) {
                dialog.querySelectorAll('.dd-media-remove-action, .dd-media-move-action')
                    .forEach(el => el.disabled = false);
                dialog.querySelectorAll('.dd-media-rename-action')
                    .forEach(el => el.disabled = true);
            } else {
                dialog.querySelectorAll('.dd-media-remove-action, .dd-media-move-action, .dd-media-rename-action')
                    .forEach(el => el.disabled = false);
            }

            // Folders can not be moved, only files.
            const isFolderSelected = [...activeItems].some(item => this.store.get(item, 'filetype') === 'directory');
            if (isFolderSelected) {
                dialog.querySelectorAll('.dd-media-move-action').forEach(el => el.disabled = true);
            }
        });

        media.addEventListener('dblclick', (e) => {
            const target = e.target.closest('.dd-media-item');
            e.preventDefault();

            if (!target) {
                return;
            }

            if (this.store.get(target, 'filetype') === 'directory') {
                this.refreshMedia(this.store.get(target, 'id'));
            } else {
                const submit = dialog.querySelector('.dd-media-submit');
                submit && (submit.click());
            }
        });
    }

    _initMoveAction(dialog) {
        const moveBtn = dialog.querySelector('.dd-media-move-action');

        moveBtn.addEventListener('click', () => {
            const fileItems = [...dialog.querySelectorAll('.dd-media-list-items > .row > .dd-media-col > .active')];

            this.moveDialog.open(fileItems, this.currentFolderId).then((moved) => {
                if (moved) {
                    this.ui.showItemDetails(false, dialog);
                    dialog.querySelectorAll('.dd-media-remove-action, .dd-media-move-action, .dd-media-rename-action')
                        .forEach(el => el.disabled = true);
                }
            });
        });
    }

    _initRenameAction(dialog) {
        const renameBtn = dialog.querySelector('.dd-media-rename-action');

        renameBtn.addEventListener('click', (e) => {
            const activeItem = dialog.querySelector('.dd-media-item.active');
            const btn = e.currentTarget;

            if (!btn.disabled && activeItem) {
                ddh.prompt(
                    ddh.translate('DD_MEDIA_RENAME_FILE_FOLDER'),
                    (val) => {
                        const currentFile = this.store.get(activeItem, 'file');
                        if (val !== currentFile) {
                            this.mediaRequest.renameFile(this.store.get(activeItem, 'id'), val)
                                .then((resultJson) => {
                                    this.store.setMultiple(activeItem, {
                                        id: resultJson.id,
                                        file: resultJson.name,
                                        url: this.settings.getResourceLink() + resultJson.name
                                    });

                                    const labelSpan = activeItem.querySelector('.dd-media-item-label span');
                                    labelSpan.textContent = resultJson.name;

                                    this.ui.showItemDetails(this.store.getAll(activeItem), dialog);
                                })
                                .catch(err => {
                                    ddh.alert(ddh.translate(err.message));
                                });
                        }
                    },
                    undefined,
                    this.store.get(activeItem, 'file')
                );
            }
        });
    }

    _initRemoveAction(dialog) {
        const removeBtn = dialog.querySelector('.dd-media-remove-action');
        removeBtn.addEventListener('click', () => {
            const items = dialog.querySelectorAll('.dd-media-item.active');

            if (removeBtn.disabled || !items.length) {
                return;
            }

            let sConfirmMsg = 'DD_MEDIA_REMOVE_CONFIRM';
            if (items.length > 1) {
                sConfirmMsg = 'DD_MEDIA_REMOVE_MANY_CONFIRM';
            } else if (this.store.get(items[0], 'filetype') === 'directory') {
                sConfirmMsg = 'DD_MEDIA_REMOVE_FOLDER_CONFIRM';
            }

            ddh.confirm(ddh.translate(sConfirmMsg), () => {
                items.forEach(item => item.classList.add('dd-media-item-removing'));

                const deleteIDs = Array.from(items).map(item => this.store.get(item, 'id'));

                this.mediaRequest.removeFiles(deleteIDs).then((response) => {
                    if (response.success) {
                        const fileCountEl = dialog.querySelector('.dd-media-file-count');
                        if (fileCountEl) {
                            fileCountEl.textContent = parseInt(fileCountEl.textContent, 10) - items.length;
                        }
                        items.forEach(item => {
                            const parent = item.parentElement;
                            if (parent) parent.remove();
                        });

                        removeBtn.disabled = true;

                        const remainingItems = dialog.querySelectorAll('.dd-media-list-items > .row > .dd-media-col');
                        if (!remainingItems.length) {
                            const mediaList = dialog.querySelector('.dd-media-list');
                            mediaList.classList.add('empty');
                        }

                        const detailsForm = dialog.querySelector('.dd-media-details-form');
                        detailsForm.style.display = 'none';
                    } else if (response.msg) {
                        items.forEach(item => item.classList.remove('dd-media-item-removing'));
                        ddh.alert(ddh.translate(response.msg));
                    }
                });
            }, undefined, true);
        });
    }

    _initDropzone(dialog) {
        Dropzone.autoDiscover = false;
        const mediaEl = dialog.querySelector('.dd-media');
        if (!mediaEl) {
            return;
        }

        const self = this;
        const previewsContainer = dialog.querySelector('.dd-media-list-items > .row');
        const previewTemplateEl = dialog.querySelector('.dd-media-list-items .dd-media-dz-helper');

        new Dropzone(mediaEl, {
            url: this.mediaRequest.getUploadUrl(mediaEl.dataset.folderid),
            parallelUploads: 10,
            previewsContainer: previewsContainer,
            previewTemplate: previewTemplateEl ? previewTemplateEl.innerHTML : '',
            clickable: dialog.querySelector('.dd-media-upload'),
            hiddenInputContainer: mediaEl,

            init: function () {
                this.on('addedfile', function () {
                    const mediaList = dialog.querySelector('.dd-media-list');
                    mediaList.classList.remove('empty');

                    const mediaTabBtn = dialog.querySelector('.dd-media-tabs .nav-tabs button[data-bs-target="#mediaList"]');
                    mediaTabBtn.click();

                    const listItems = dialog.querySelector('.dd-media-list-items');
                    if (listItems && previewsContainer) {
                        listItems.scrollTop = previewsContainer.offsetHeight;
                    }
                });

                this.on('success', (file, response) => {
                    const itemEl = file.previewElement.querySelector('.dd-media-item');
                    if (itemEl) {
                        const thumbEl = itemEl.querySelector('.dd-media-thumb');
                        thumbEl.src = response.thumb;
                        self.store.setMultiple(itemEl, {
                            id: response.id,
                            file: response.file,
                            filetype: response.filetype,
                            filesize: response.filesize,
                            imagesize: response.imagesize || '',
                            thumb: response.thumb,
                        });
                        itemEl.querySelector('.dd-media-item-label span').textContent = response.file;
                        itemEl.dataset.filetype = response.filetype;
                        itemEl.click();
                        self.dd.makeMovable(itemEl);
                    }

                    const fileCountEl = dialog.querySelector('.dd-media-file-count');
                    if (fileCountEl) {
                        const count = parseInt(fileCountEl.textContent, 10) || 0;
                        fileCountEl.textContent = count + 1;
                    }
                });

                this.on('complete', (file) => {
                    const itemEl = file.previewElement.querySelector('.dd-media-item');
                    if (itemEl) {
                        if (!file.type.match(/image\.*/)) {
                            itemEl.querySelector('.dd-media-thumb').style.display = 'none';
                            itemEl.querySelector('.dd-media-icon-file').style.display = '';
                            itemEl.querySelector('.dd-media-icon-folder').style.display = 'none';
                            itemEl.classList.add('no-thumb');
                        }

                        itemEl.querySelector('.dd-media-item-label').style.display = '';
                    }
                });
            },

            error: function (file, responseJson) {
                const previewEl = file.previewElement;
                if (previewEl) {
                    previewEl.classList.add('dz-error');
                    const errorEl = previewEl.querySelector('.dd-media-item-error');
                    if (errorEl) {
                        errorEl.style.display = '';
                        errorEl.textContent = ddh.translate(responseJson.error);
                    }
                }
            }
        });
    }

    _initFolderActions(dialog, folderId) {
        const folderActionBtn = dialog.querySelector('.dd-media-folder-action');
        const folderUpActionBtn = dialog.querySelector('.dd-media-folder-up-action');

        folderActionBtn.addEventListener('click', () => {
            ddh.prompt(ddh.translate('DD_MEDIA_ADD_FOLDER'), (val) => {
                this.mediaRequest.addFolder(val)
                    .then((res) => {
                        if (res.id) {
                            this.ui.addMediaItem({
                                id: res.id,
                                file: res.name,
                                filetype: 'directory',
                                filesize: 0,
                                thumb: '',
                                imagesize: ''
                            }, true);

                            const mediaList = dialog.querySelector('.dd-media-list');
                            mediaList.classList.remove('empty');
                            const fileCountEl = dialog.querySelector('.dd-media-file-count');
                            fileCountEl.textContent = parseInt(fileCountEl.textContent, 10) + 1;
                        }
                    })
                    .catch((err) => {
                        ddh.alert(ddh.translate(err.message));
                    });
            });
        });

        dialog.querySelectorAll('.dd-media-breadcrumb-root-action').forEach((rootBtn) => {
            rootBtn.addEventListener('click', () => {
                this.refreshMedia();
            });
        });

        if (folderId) {
            folderActionBtn.style.display = 'none';
            folderUpActionBtn.addEventListener('click', () => {
                this.refreshMedia();
            });
        } else {
            folderUpActionBtn.disabled = true;
        }
    }

    _loadMoreMediaContent(page = 0) {
        this.mediaRequest.fetchMoreFiles(page, this.currentFolderId).then(data => {
            data.files.forEach(file => {
                this.ui.addMediaItem(file);
            });
            if (data.more) {
                this._loadMoreMediaContent(page + 1);
            }
        });
    }
}
