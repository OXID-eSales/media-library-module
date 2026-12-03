<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

$sLangName = 'Deutsch';

$aLang = array(
    // Charsets
    'charset' => 'UTF-8',
    // 'charset' => 'ISO-8859-15',

    // Lang-Strings
    'SHOP_MODULE_GROUP_main'                                => 'Allgemein',
    'SHOP_MODULE_ddoeMediaLibraryAlternativeImageDirectory' => 'Alternatives Bild-URL',
    'SHOP_MODULE_ddoeMediaLibraryFallbackMediaId' => 'Standard-Medien-ID (Ersatzanzeige)',
    'HELP_SHOP_MODULE_ddoeMediaLibraryFallbackMediaId' => 'Dieses Medium wird angezeigt, wenn ein eigentlich eingebundenes Medium in der Mediathek nicht mehr vorhanden ist. Die Medien-ID findest du in der Liste der Mediathek unter "Medien-Informationen".',

    'SHOP_MODULE_GROUP_limitations' => 'Einschränkungen',
    'SHOP_MODULE_oeMediaLibraryAllowedExtensions' => 'Erlaubte Dateierweiterungen (kommagetrennt, Groß- und Kleinschreibung wird nicht beachtet)',

    // Base Module

    'DD_CLOSE'          => 'Schlie&szlig;en',
    'DD_CANCEL'         => 'Abbrechen',
    'DD_APPLY'          => 'Übernehmen',
    'DD_OK'             => 'OK',
    'DD_CONFIRM_DIALOG' => 'Bestätigung erforderlich!',
    'DD_CONFIRM'        => 'Bestätigen',
    'DD_INFORMATION'    => 'Information',

    'DD_MEDIA_DIALOG'                 => 'Mediathek',
    'DD_MEDIA_LIST'                   => 'Medien',
    'DD_MEDIA_UPLOAD'                 => 'Upload',
    'DD_MEDIA_REMOVE'                 => '<i class="bi bi-x-circle-fill"></i> Datei unwiderruflich löschen',
    'DD_MEDIA_REMOVE_ERR'             => 'Löschen fehlgeschlagen',
    'DD_MEDIA_REMOVE_FALLBACK_ERR'    => 'Das Fallback-Bild (ID: %s) kann nicht gelöscht werden. Heben Sie die Auswahl auf und versuchen Sie es erneut.',
    'DD_MEDIA_REMOVE_FALLBACK_FOLDER_ERR' => 'Dieser Ordner (ID: %s) kann nicht gelöscht werden, da er das Fallback-Bild enthält.',
    'DD_MEDIA_REMOVE_CONFIRM'         => 'Möchten Sie die Datei wirklich unwiderruflich löschen?',
    'DD_MEDIA_REMOVE_MANY_CONFIRM'    => 'Möchten Sie die Dateien wirklich unwiderruflich löschen?',
    'DD_MEDIA_REMOVE_FOLDER_CONFIRM'  => 'Möchten Sie den Ordner wirklich unwiderruflich löschen?',
    'DD_MEDIA_FALLBACK_INFO'          => 'Datei auswählen <strong>für den Upload</strong>',
    'DD_MEDIA_UPLOAD_INFO'            => 'Datei hierhin ziehen <strong>für den Upload</strong><br><small>oder hier klicken</small>',
    'DD_MEDIA_DRAG_INFO'              => 'Datei hierhin ziehen <strong>für den Upload</strong>',
    'DD_MEDIA_EMPTY_LIST'             => 'Keine Medien vorhanden',
    'DD_MEDIA_FILETYPE_NOT_ALLOWED'   => 'Dateiformat nicht erlaubt!',
    'DD_MEDIA_FILES_FOUND'            => 'Dateien in der Mediathek',
    'DD_MEDIA_SEARCH'                 => 'Suche',
    'DD_MEDIA_MULTIPLE_INFO'          => 'STRG + Mausklick für Mehrfachauswahl',
    'DD_MEDIA_NEW_FOLDER'             => 'Neuer Ordner',
    'DD_MEDIA_ADD_FOLDER'             => 'Neuen Ordner hinzufügen',
    'DD_MEDIA_RENAME_FILE_FOLDER'     => 'Datei/Ordner umbenennen',
    'DD_MEDIA_RENAME_FILE_FOLDER_BTN' => 'Umbenennen',
    'DD_MEDIA_DELETE_FILE_FOLDER_BTN' => 'Löschen',

    'DD_MEDIA_BREADCRUMB_PATH'        => 'Pfad',
    'DD_MEDIA_BREADCRUMB_ROOT'        => 'Stammverzeichnis',

    'DD_MEDIA_LEVEL_UP'               => 'Ebene hoch',
    'DD_MEDIA_LEVEL_UP_DROP_HINT'     => 'Datei hierher ziehen, um sie in den übergeordneten Ordner zu verschieben',
    'DD_MEDIA_MOVE_FILE_BTN'          => 'Verschieben',
    'DD_MEDIA_MOVE_TITLE'             => 'Dateien verschieben',
    'DD_MEDIA_MOVE_TO'                => 'Ausgewählte Dateien verschieben nach:',
    'DD_MEDIA_MOVE_NO_TARGET'         => 'Es gibt keinen anderen Ordner, in den die Dateien verschoben werden können.',
    'DD_MEDIA_MOVE_FILE_ERR'          => 'Bild kann nicht verschoben werden, weil es in Verwendung ist!',
    'DD_MEDIA_RENAME_FILE_ERR'        => 'Bild oder Ordner kann nicht umbenannt werden, weil es in Verwendung ist!',
    'DD_MEDIA_IMG_URL'                => 'Bild-URL',
    'DD_MEDIA_ALT_TEXT'                => 'Alt-Text',
    'DD_MEDIA_ALT_TEXT_PLACEHOLDER'  => 'Alt-Text eingeben',
    'DD_MEDIA_ALT_TEXT_LANG_SELECTOR' => 'Sprache auswählen',
    'DD_MEDIA_ALT_TEXT_SAVE_SUCCESS' => 'Alt-Texte erfolgreich gespeichert!',
    'DD_MEDIA_ALT_TEXT_SAVE_ERROR' => 'Fehler beim Speichern der Alt-Texte.',
    'DD_SAVE_ALT_TEXTS'          => 'Alt-Texte speichern',

    'OE_MEDIA_LIBRARY_EXCEPTION_INVALID_FILE_EXTENTION' => 'Ungültige Dateierweiterung',
    'OE_MEDIA_LIBRARY_EXCEPTION_FILENAME_EMPTY' => 'Dateiname darf nicht leer sein',
    'OE_MEDIA_LIBRARY_EXCEPTION_FILENAME_STARTS_DOT' => 'Dateiname darf nicht mit "." beginnen',
    'OE_MEDIA_LIBRARY_EXCEPTION_FILE_NOT_UPLOADED' => 'Datei wurde nicht hochgeladen',
    'OE_MEDIA_LIBRARY_EXCEPTION_SVG_DISALLOWED_CONTENT' => 'Die SVG-Datei enthält nicht erlaubte Inhalte (z.B. Skripte oder Event-Handler) und wurde abgelehnt.',
    'OE_MEDIA_LIBRARY_EXCEPTION_INVALID_FILE_MIME' => 'Der Inhalt der hochgeladenen Datei stimmt nicht mit der Dateierweiterung überein und wurde abgelehnt.',
    'OE_MEDIA_LIBRARY_EXCEPTION_INVALID_IMAGE_CONTENT' => 'Die Bilddatei ist fehlerhaft oder enthält Nicht-Bild-Inhalte und wurde abgelehnt.',
);
