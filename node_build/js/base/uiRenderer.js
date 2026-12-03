/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */
import '../../scss/base.scss'
import {DIContainer} from "./DIContainer.ts";
import {AltTextManagerInterface} from "./altText/AltTextManagerInterface.ts";
import {DataStoreInterface} from "./dataStore/DataStoreInterface.ts";
import {DragDropHandlerInterface} from "./dragDrop/DragDropHandlerInterface.ts";
import {formatFileSize} from "./FileSize.ts";

export default class UIRenderer {
    get store() {
        return DIContainer.resolve(DataStoreInterface);
    }

    get dd() {
        return DIContainer.resolve(DragDropHandlerInterface);
    }

    get altTextManager() {
        return DIContainer.resolve(AltTextManagerInterface);
    }

    showItemDetails(file, dialog = document.querySelector('.dd-media')?.closest('.modal')) {
        if (!dialog) return;

        const form = dialog.querySelector('.dd-media-details-form');
        if (!form) return;

        if (!file) {
            form.style.display = 'none';
            return;
        }

        const previewIcon = form.querySelector('.dd-media-details-preview-icon');
        const dirIcon = form.querySelector('.dd-media-details-dir-icon');
        const preview = form.querySelector('.dd-media-details-preview');
        const urlEl = form.querySelector('.dd-media-url');
        const nameEl = form.querySelector('.dd-media-details-name');
        const infosEl = form.querySelector('.dd-media-details-infos');
        const idEl = form.querySelector('.dd-media-details-id');
        const inputUrl = form.querySelector('.dd-media-details-input-url');
        const linkUrl = form.querySelector('.dd-media-details-link-url');

        if (file.preview) {
            previewIcon.style.display = 'none';
            dirIcon.style.display = 'none';
            preview.src = file.preview;
            preview.style.display = '';
            urlEl.style.display = '';
        } else {
            if (file.filetype === 'directory') {
                dirIcon.style.display = '';
                previewIcon.style.display = 'none';
                urlEl.style.display = 'none';
            } else {
                dirIcon.style.display = 'none';
                previewIcon.style.display = '';
                urlEl.style.display = '';
            }
            preview.style.display = 'none';
        }

        const fileInfo = file.imagesize
            ? `${file.imagesize} | ${formatFileSize(file.filesize)}`
            : '';

        nameEl.textContent = file.file;
        infosEl.textContent = fileInfo;
        idEl.textContent = file.id;
        inputUrl.value = file.url;
        linkUrl.setAttribute('href', file.url);
        form.style.display = '';

        if(file.filetype !== 'directory') {
            form.querySelector('#alt-attribute-wrapper').classList.replace('d-none', 'd-block');
            form.dataset.mediaId = file.id;
            form.dataset.mediaType = 'file';
            this.altTextManager.show(file.id, form);
        } else {
            form.querySelector('#alt-attribute-wrapper').classList.replace('d-block', 'd-none');
        }
    }

    addMediaItem({ id, file, filetype, filesize, thumb, imagesize }, prepend = false) {
        const template = document.querySelector('.dd-media-list-items .dd-media-dz-helper > div');
        const wrap = template.cloneNode(true);
        const item = wrap.querySelector('.dd-media-item');
        this.store.setMultiple(item, { id, file, filetype, filesize, imagesize });
        item.dataset.filetype = filetype;

        const thumbEl = wrap.querySelector('.dd-media-thumb');
        const iconFile = wrap.querySelector('.dd-media-icon-file');
        const iconFolder = wrap.querySelector('.dd-media-icon-folder');

        if (!thumb) {
            thumbEl.style.display = 'none';
            if (filetype === 'directory') {
                iconFile.style.display = 'none';
                iconFolder.style.display = '';
            } else {
                iconFile.style.display = '';
                iconFolder.style.display = 'none';
            }
            item.classList.add('no-thumb');
        } else {
            thumbEl.src = thumb;
            thumbEl.style.display = '';
            item.classList.remove('no-thumb');
        }

        const label = item.querySelector('.dd-media-item-label');
        label.style.display = '';
        const span = label.querySelector('span');
        span.textContent = file;
        const container = document.querySelector('.dd-media-list-items > .row');
        if (prepend) {
            container.prepend(wrap);
        } else {
            container.appendChild(wrap);
        }

        this.dd.makeMovable(item);

        return item;
    }

    /**
     * Adds the "..." item for the parent folder at the top of a subfolder list, a click on it opens the parent folder.
     * Subfolders only exist in the root folder, so the parent folder is always the root folder.
     */
    addParentFolderItem() {
        const item = this.addMediaItem({
            id: '',
            file: '...',
            filetype: 'directory',
            filesize: 0,
            thumb: '',
            imagesize: '',
        }, true);
        item.classList.add('dd-media-parent-item');
    }
}
