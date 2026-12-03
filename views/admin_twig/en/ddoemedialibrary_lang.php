<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

$sLangName = 'English';

$aLang = array(
    // Charsets
    'charset' => 'UTF-8',
    // 'charset' => 'ISO-8859-15',

    // Lang-Strings
    'SHOP_MODULE_GROUP_main'                                => 'General',
    'SHOP_MODULE_ddoeMediaLibraryAlternativeImageDirectory' => 'Alternative image URL',
    'SHOP_MODULE_ddoeMediaLibraryFallbackMediaId' => '"Fallback" media ID',
    'HELP_SHOP_MODULE_ddoeMediaLibraryFallbackMediaId' => 'This media file will be shown if a referenced media item was removed from the Media gallery. You can find the media ID in the Media gallery list under "Media information".',

    'SHOP_MODULE_GROUP_limitations' => 'Limitations',
    'SHOP_MODULE_oeMediaLibraryAllowedExtensions' => 'Allowed file extensions (comma separated, case insensitive)',

    // Base Module

    'DD_CLOSE'          => 'Close',
    'DD_CANCEL'         => 'Cancel',
    'DD_APPLY'          => 'Apply',
    'DD_OK'             => 'OK',
    'DD_CONFIRM_DIALOG' => 'Confirmation required!',
    'DD_CONFIRM'        => 'Confirm',
    'DD_INFORMATION'    => 'Information',

    'DD_MEDIA_DIALOG'                 => 'Media gallery',
    'DD_MEDIA_LIST'                   => 'Media list',
    'DD_MEDIA_UPLOAD'                 => 'Upload',
    'DD_MEDIA_REMOVE'                 => '<i class="bi bi-x-circle-fill"></i> Delete data irrevocably',
    'DD_MEDIA_REMOVE_CONFIRM'         => 'Do you really want to delete this file irrevocably?',
    'DD_MEDIA_REMOVE_ERR'             => 'Deletion failed',
    'DD_MEDIA_REMOVE_FALLBACK_ERR'    => 'The fallback image (ID: %s) cannot be deleted. Deselect it and try again.',
    'DD_MEDIA_REMOVE_FALLBACK_FOLDER_ERR' => 'This folder (ID: %s) cannot be deleted because it contains the fallback image.',
    'DD_MEDIA_REMOVE_MANY_CONFIRM'    => 'Do you really want to delete the selected files irrevocably?',
    'DD_MEDIA_REMOVE_FOLDER_CONFIRM'  => 'Do you really want to delete this folder irrevocably?',
    'DD_MEDIA_FALLBACK_INFO'          => 'Choose data <strong>for upload</strong>',
    'DD_MEDIA_UPLOAD_INFO'            => 'Drag file here <strong>for upload</strong><br><small>or click here</small>',
    'DD_MEDIA_DRAG_INFO'              => 'Drag file here <strong>for upload</strong>',
    'DD_MEDIA_EMPTY_LIST'             => 'No media available',
    'DD_MEDIA_FILETYPE_NOT_ALLOWED'   => 'File type not allowed!',
    'DD_MEDIA_FILES_FOUND'            => 'Files in the media gallery',
    'DD_MEDIA_SEARCH'                 => 'Search',
    'DD_MEDIA_MULTIPLE_INFO'          => 'CTRL + left click for multi choice',
    'DD_MEDIA_NEW_FOLDER'             => 'New folder',
    'DD_MEDIA_ADD_FOLDER'             => 'Add new folder',
    'DD_MEDIA_RENAME_FILE_FOLDER'     => 'Rename file/folder',
    'DD_MEDIA_RENAME_FILE_FOLDER_BTN' => 'Rename',
    'DD_MEDIA_DELETE_FILE_FOLDER_BTN' => 'Delete',

    'DD_MEDIA_BREADCRUMB_PATH'        => 'Path',
    'DD_MEDIA_BREADCRUMB_ROOT'        => 'Root',

    'DD_MEDIA_LEVEL_UP'               => 'Level up',
    'DD_MEDIA_LEVEL_UP_DROP_HINT'     => 'Drop a file here to move it to the parent folder',
    'DD_MEDIA_MOVE_FILE_BTN'          => 'Move',
    'DD_MEDIA_MOVE_TITLE'             => 'Move files',
    'DD_MEDIA_MOVE_TO'                => 'Move the selected files to:',
    'DD_MEDIA_MOVE_NO_TARGET'         => 'There is no other folder to move the files to.',
    'DD_MEDIA_MOVE_FILE_ERR'          => 'Image can not be moved because it is in use!',
    'DD_MEDIA_RENAME_FILE_ERR'        => 'Image or folder can not be renamed because it is in use!',
    'DD_MEDIA_IMG_URL'                => 'Image URL',
    'DD_MEDIA_ALT_TEXT'                => 'Alt text',
    'DD_MEDIA_ALT_TEXT_PLACEHOLDER'  => 'Enter alt text',
    'DD_MEDIA_ALT_TEXT_LANG_SELECTOR'  => 'Select language',
    'DD_MEDIA_ALT_TEXT_SAVE_SUCCESS' => 'Alt texts saved successfully!',
    'DD_MEDIA_ALT_TEXT_SAVE_ERROR' => 'Failed to save alt texts.',
    'DD_SAVE_ALT_TEXTS'          => 'Save Alt Texts',

    'OE_MEDIA_LIBRARY_EXCEPTION_INVALID_FILE_EXTENTION' => 'Invalid file extension',
    'OE_MEDIA_LIBRARY_EXCEPTION_FILENAME_EMPTY' => 'Filename cannot be empty',
    'OE_MEDIA_LIBRARY_EXCEPTION_FILENAME_STARTS_DOT' => 'Filename cannot start with "."',
    'OE_MEDIA_LIBRARY_EXCEPTION_FILE_NOT_UPLOADED' => 'File was not uploaded',
    'OE_MEDIA_LIBRARY_EXCEPTION_SVG_DISALLOWED_CONTENT' => 'The SVG file contains disallowed content (e.g. scripts or event handlers) and was rejected.',
    'OE_MEDIA_LIBRARY_EXCEPTION_INVALID_FILE_MIME' => 'The uploaded file content does not match its extension and was rejected.',
    'OE_MEDIA_LIBRARY_EXCEPTION_INVALID_IMAGE_CONTENT' => 'The image file is malformed or contains non-image content and was rejected.',
);
