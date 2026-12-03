# Change Log for Media Library Module

All notable changes to this project will be documented in this file.
The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

## [7.0.0] - unreleased

### Added
- `GET /api/oeml-admin-translations` shop API route, returning the admin translations of the current session template language as JSON (`LanguageController::getTranslations()`)
- The module JS is moved to TypeScript with tsyringe dependency injection. Converted so far:
  - `DialogInterface`, `InteractionInterface` (`confirm`, `prompt`, `alert`), `LanguageInterface` and `SettingsInterface` - split out of `helper.js` (`ddh`)
  - `MediaRequestInterface` - all requests of the media dialog, replaces `fileManager.js`
  - `AltTextManagerInterface` - replaces `altAttribute.js`
  - `DragDropHandlerInterface` - replaces `dragDropHandler.js`
  - `DataStoreInterface` - registered in the DI container, so all classes share one instance
- JS unit tests (Vitest) and the npm scripts `typecheck`, `lint`, `test` and `test:coverage`
- Shared DI runtime based on `tsyringe`, so admin modules can use one DI container
  - Built separately into `out/di/js/di.min.js`, together with `reflect-metadata`
  - Import map template `@ddoemedialibrary/di/importmap.html.twig`, mapping `tsyringe` to the shared runtime. Every page loading scripts which import `tsyringe` has to include it before the first module script
  - Console warning for `container.afterResolution()` callbacks whose service is not registered yet when the page is loaded, e.g. because of a mistyped `Symbol.for` key
- The main media library template includes the import map, so the media library can use the shared DI container
- Moving media out of folders and between folders
  - "Move" button in the media list toolbar, moving the selected files to a folder chosen in a folder tree (`MoveDialogInterface`)
  - Files can be dragged onto "Level up" inside a folder to move them to the parent folder
  - `MediaController::folders()` action and `MediaRepositoryInterface::getFolders()`, listing the folders of the current shop with their parent folder ids
- Nested folders: "New folder" creates the folder in the current folder, "Level up" opens the parent folder and the path shows all parent folders
  - `FolderPathRepositoryInterface`, resolving the parent folders and the path of a folder
  - `MediaInterface::getPath()`, the path of the media relative to the media directory
  - `FolderServiceInterface::createCustomDir()` takes the id of the parent folder, the `addFolder` action reads it from the `folderid` parameter
  - Language constants `DD_MEDIA_MOVE_FILE_BTN`, `DD_MEDIA_MOVE_TITLE`, `DD_MEDIA_MOVE_TO`, `DD_MEDIA_MOVE_NO_TARGET` and `DD_MEDIA_LEVEL_UP_DROP_HINT`

### Changed
- Drop usage of deprecated shop `Request` class from module Request service
  - `RequestInterface::getStringRequestParameter()` returns the raw value now, not HTML escaped
- Database migrations are not executed on module activation anymore. Run them manually after installing or updating the module as describe in the installation instructions.
- `declare(strict_types=1)` is used in all module classes now, so wrong scalar types inside the module throw a `TypeError` instead of being silently converted; code calling the module is not affected
- `MediaWrapperController` extends `AdminDetailsController` instead of `MediaController` now, as it did not use any of the media dialog functionality
- Show loading icon instead of empty interface preload
- `BreadcrumbServiceInterface::getBreadcrumbsByRequest()` replaced by `getBreadcrumbs(string $folderId)` - the folder id is passed by the caller instead of being read from the request; an empty folder id returns the root breadcrumb only
- The "Root" breadcrumb in the media library is translated now
- `Breadcrumb\DataType` namespace renamed to `Breadcrumb\DTO` - `Breadcrumb` and `BreadcrumbInterface` moved accordingly
- `LanguageInterface::getLanguageStringsArray()` replaced by `getAdminLanguageStringsArray()` - it returns the admin translations of the current template language
- The media library JS loads its translations from the `GET /api/oeml-admin-translations` route, `window.i18n` is only used as a fallback
- The media dialog no longer sends the parameters the shop ignores: `file`, `folder` and `thumb` on `movefile`, `folderid` on `remove`
- `tsyringe` and `reflect-metadata` are not bundled into the media library scripts anymore, they are loaded from the shared runtime via the import map
- `npm run build` builds the DI runtime as well, `npm run build:di` builds only the DI runtime
- `DragDropHandlerInterface::moveFile()` takes the target folder id instead of the folder element and resolves to whether the file was moved
- The folder name of media in subfolders is the path of all its folders, e.g. `folder/subfolder`; media URLs and the old media path mapping support these paths
- Deleting a folder deletes its subfolders with their files, and the folder of the fallback media can not be deleted together with any of its parent folders
- Drop targets are highlighted by the `ui-droppable-active` and `ui-droppable-hover` classes of jQuery UI instead of `ui-state-hover`

### Deprecated
- `MediaLangJs` controller (`ddoelangjs`) - use the `GET /api/oeml-admin-translations` route instead
  - The route only returns the translations list, it does not set the `window.i18n` object as `MediaLangJs` did
- The `ddh` JS export - it is kept as a wrapper around the new `Dialog`, `Interaction` and `Language` services for the Visual CMS and wysiwyg modules

### Removed
- `MediaController::getBreadcrumb()` - the breadcrumbs are passed to the media dialog template as the `breadcrumbs` template parameter now
- Unused SVG validation leftovers, superseded by `Validation\Validator\ContentValidator\Svg` - the `Image\Sanitizer` directory and the `Validation\Validator\SvgContentValidator`
- Registering file formats via the `oxid_esales.media_library.validation.file_format` service tag. The supported formats are defined in `FileFormatRegistry` itself now; to add or change formats, decorate `FileFormatRegistryInterface`
- `LanguageInterface::getLanguageStringsArray()` - use `getAdminLanguageStringsArray()` instead

### Fixed
- Media could be moved into a folder, but not out of it again: `MediaServiceInterface::moveToFolder()` and the `movefile` action accept an empty folder id for the root folder now
- Moving media to the folder it is already in does not rename the file anymore
- Folders were not highlighted while a file was dragged over them
- `DocumentNameValidatorChain` now implements `DirectoryNameValidatorChainInterface` and `FileNameValidatorChainInterface`, matching the service ids it is registered under

## [6.0.0] - 2026-10-08

### Added
- `MediaLookupContextInterface` and `MediaLookupContext`, letting a caller describe which feature requested a media item
  - Optional `MediaLookupContextInterface` parameter on `MediaFacadeInterface::getMedia()` and `getMediaUrl()`, logged with the warning written when the requested media is not found
  - The fallback media lookup carries its own `MediaLookupContext`, logging the trigger `MediaLibrary/FallbackMedia` and the originally requested media id as identifier
- Placeholder image, added to the media library and set as the fallback media on module activation
- The media item configured as the fallback image, and the folder containing it, are protected against deletion in the media library

### Changed
- `MediaFacadeInterface` changes:
  - `getMedia()` and `getMediaUrl()` take an additional optional parameter. **Callers are unaffected, but classes implementing or decorating `MediaFacadeInterface` must update their signatures**
  - The public method bacame private in the implementation - `MediaFacade::getMediaObject`. Noone should rely on the method that is not in the interface.
- Logging of the Not found media cases is moved to original MediaFacade implementation (was in the fallback decorator)
- The `"Fallback" media ID` setting now has a default value pointing at the shipped placeholder image
- Updated to work with OXID eShop 7.6.x
- Updated `squizlabs/php_codesniffer` from `3.*` to `^4.0`
- Updated `intervention/image` from `^3.3` to `^4.0`
- Newly created folders now appear at the top of the media library list instead of at the end
- Assets are built with Vite 8 and Sass 1.80 now, which requires Node 22.12 or newer (or Node 24 and newer)
- Deprecated Sass syntax replaced in the module styles

### Fixed
- Uploaded items now show the file name stored by the server instead of the original name of the uploaded file

## [5.2.0] - 2026-10-08

### Added
- Changes from 4.3.0

### Fixed
- `FallbackMediaFacadeDecorator` no longer search for an empty fallback media id and trhows the original exception instead.

## [5.1.0] - 2026-05-13

### Added
- Changes from 4.2.0

## [5.0.0] - 2026-04-09

### Changed
- Updated to work with OXID eShop 7.5.x
- Minimum PHP version is now 8.3, tested up to PHP 8.5
- `MediaRepository` and `PreloadMediaRepository` uses `QueryBuilderFactoryInterface` instead of Connection
- Removed Bootstrap 3 CSS classes from templates
- Replaced Font Awesome with Bootstrap Icons

### Added
- Media library search field now matches against media ID in addition to filename

## [4.3.0] - 2026-10-08

### Added
- `setMediaUrlStore()` takes the object the media urls are kept in, so that frames evaluating this module separately can share one store

### Deprecated
- `preloadMediaUrls()` in favour of `setMediaUrlStore()`, which it now delegates to
    - it will keep working but changed its meaning: the given object is used as the media url store itself instead of being copied into a module private cache.

### Fixed
- Media urls set while inserting an image are now visible to the editor the image was inserted into, which evaluates this module in a different frame

## [4.2.0] - 2026-05-13

### Added
- SVG upload content validation: rejects files containing scripts, foreign objects, `on*` event handlers, or `javascript:`/`data:` URLs
- MIME-type validation on every upload: rejects files whose sniffed content type does not match the declared extension
- Raster-image content validation for `jpg`, `jpeg`, `gif`, `png`, `webp`, `avif`: files that do not parse as a valid image are rejected
- `FileFormatRegistry` mapping allowed extensions to accepted MIME types; integrators can register additional formats via service configuration
- `ContentValidatorInterface` for per-format content checks; tagged services are auto-discovered by the upload chain
- `FilePathInterface::getExtension()` returns the lowercased file extension

### Changed
- Apply consistent filename sanitization across upload and rename
- `composer.json` now declares `ext-dom`

### Security
- Reject path-traversal characters (`/`, `\`, `..` segments, null bytes) in upload filenames

### Note for integrators
- The upload validator chain now adds `MimeTypeValidator` and `ContentValidatorDispatcher` after `FileExtensionValidator`. Modules that fully replace `UploadedFileValidatorChainInterface` need to list both validators in the same order to retain the upload-content protection.
- `FilePathInterface` adds a new method `getExtension()`. Modules implementing this interface themselves need to add the method, returning the lowercased file extension.

### Fixed
- Ctrl+click multi-select was not working due to wrong event button check.

## [4.1.0] - 2025-11-10

### Added
- new JS Media service to store and map media urls

## [4.0.0] - 2025-10-15

### Added
- "Fallback" image feature
- "oeMediaUrl" twig function to get URL to the media by ID, also uses Fallback image if requested one is not found.
- `MediaIdByPathFacadeInterface::getMediaIdByPath` to calculate Media id by media path or url
- `MediaFacadeInterface` for accessing media objects in other modules
- Exception thrown on JsonResponse creation if the json encoding fails, instead of returning an empty string
- Supported PHP range added to PHPStan configuration for better compatibility ensurance
- Update phpstan level 6 -> 8
- Support for alternative (alt) text per language for media items.
- New database table for storing alt texts per language.
- Media detail view: Language selector and alt text field with AJAX save, defaulting to shop language.
- DTO for alt text data.
- Repository for managing alt text persistence and retrieval.
- Twig function/helper for retrieving alt text in templates.
- Temporal `ViewConfig::formJsFileUrl` method to append file modification date to js file paths, which prevents caching issues after updates.

### Changed
- Update to Bootstrap 5
- Migrated from less to sass
- Constructors with "iterator" promoted properties where the type is important now using regular properties
  - `ThumbnailGeneratorAggregate`
  - `DocumentNameValidatorChain`
  - `UploadedFileValidatorChain`
- Update phpstan level 6 -> 8
- Media library javascript refactored and split to different classes:
  - DataStore class – manages metadata for DOM elements, with support for memory-only and persistent (DOM dataset) storage.
  - MediaContent class – encapsulates loading and rendering of media items.
  - FileManager class – API interaction and resource management for media.
  - UIRenderer class – handles UI rendering logic for media items and dialogs.
  - DragDropHandler class – manages drag & drop actions within the media library.
- Replaced most jQuery DOM manipulation with native DOM APIs.
- Public js method `open([filter], [multiple], callback)` changed to `open(options = {}, callback)` where `options` is an object ({ filter, multiple }).
- Public js method `init([filter], [multiple], callback)` changed to `init(options = {}, callback)` where `options` is an object ({ filter, multiple }).
- Media repository and DTOs updated to support alt text per language.
- Added alt text rendering for images in all shortcodes that use media items via `getMediaAltText`.

### Fixed
- MediaRepositoryInterface::getMediaById return should not be null possible, as exception is thrown in this case
- Issues reported by phpstan level increase
- Wrong language calculated by default in `MediaLangJs` controller, now it uses active template language

### Removed
- Overlay functionality removed, use the Modal instead.

## [3.0.1] - Unreleased

### Fixed
- Development recipe to not require the media library module twice

## [3.0.0] - 2025-04-10

### Added
- Support of PHP 8.4

### Changed
- Removed Grunt entirely and migrated all build tasks to Vite
- Migrated all JavaScript files to ES Modules
- jQuery updated to v3.7.1 version

### Removed
- External libraries from vendor directory. They are installed using Node.js now
- Completely removed Grunt and its dependencies from the project

## [2.1.1] - 2024-10-23

### Fixed
- Merged the fixes from v2.0.1

## [2.1.0] - 2024-10-14

### Changed
- Upgrade phpunit to 11.x

### Removed
- Support of PHP 8.1

## [2.0.1] - 2024-10-23

### Fixed
- Fixed empty error box for errorous add folder and rename folder actions

## [2.0.0] - 2024-10-10

### Added
- New methods for building the paths to the thumbnail easier: `ThumbnailResourceInterface`: `getPathToThumbnailFile`, `getUrlToThumbnailFile`
- New response strategy `ResponseInterface::errorResponseAsJson`
- New module setting added to handle allowed file extensions `ModuleSettingsInterface::getAllowedExtensions`
- Validations for File: Cannot start from dot, Cannot be empty string. Extensions checked to be from the allowed list. [#0007025](https://bugs.oxid-esales.com/view.php?id=7025)
- Validations for Directory: Cannot start from dot, cannot be empty string.
- Validations for Uploaded file: All regular file validations + Checking if file was successfully uploaded at all. [#0006785](https://bugs.oxid-esales.com/view.php?id=6785)
- New method to get uploaded file data `UIRequestInterface::getUploadedFile`, also `UploadedFileInterface` data type.

### Changed
- Improved the element layout to show errors with better visibility.
- Improved the way errors handled from controllers to user interface during upload, addfolder and rename actions.
- `ModuleSettingsInterface` moved to `Settings` domain/namespace.
- `NamingServiceInterface::sanitizeFilename` method input parameter renamed to `$fileName`

### Fixed
- Use correct interface for shop id calculation
- Reformat js and styles for better readability
- The thumbnail generation process doesn't explode anymore if something goes wrong, like - the origin is missing [#0006785](https://bugs.oxid-esales.com/view.php?id=6785)

### Removed
- `validateFileName` method in NamingServiceInterface. This part extracted to Validation domain, and now expanded to handle various cases.

## [1.0.0] - 2024-03-12

Module extracted from wysiwyg module, and used by it now

### Added
- Folder functionality for media library
- Possibility to rename of images
- Check for allowed file types during upload [PR-19](https://github.com/OXID-eSales/ddoe-wysiwyg-editor-module/pull/19)
- All file types enabled in config.inc.php are uploadable now including to not only images

### Changed
- Thumbnails are generated on demand and the type of thumbnail file is matching the original image type
- Alternative image directory setting renamed to fit its functionality: Alternative image URL

[7.0.0]: https://github.com/OXID-eSales/media-library-module/compare/v6.0.0..b-7.7.x
[6.0.0]: https://github.com/OXID-eSales/media-library-module/compare/v5.2.0..v6.0.0
[5.2.0]: https://github.com/OXID-eSales/media-library-module/compare/v5.1.0..v5.2.0
[5.1.0]: https://github.com/OXID-eSales/media-library-module/compare/v5.0.0..v5.1.0
[5.0.0]: https://github.com/OXID-eSales/media-library-module/compare/v4.1.0..v5.0.0
[4.3.0]: https://github.com/OXID-eSales/media-library-module/compare/v4.2.0..v4.3.0
[4.2.0]: https://github.com/OXID-eSales/media-library-module/compare/v4.1.0..v4.2.0
[4.1.0]: https://github.com/OXID-eSales/media-library-module/compare/v4.0.0..v4.1.0
[4.0.0]: https://github.com/OXID-eSales/media-library-module/compare/v3.0.1..v4.0.0
[3.0.1]: https://github.com/OXID-eSales/media-library-module/compare/v3.0.0..v3.0.1
[3.0.0]: https://github.com/OXID-eSales/media-library-module/compare/v2.1.1..v3.0.0
[2.1.1]: https://github.com/OXID-eSales/media-library-module/compare/v2.1.0..v2.1.1
[2.1.0]: https://github.com/OXID-eSales/media-library-module/compare/v2.0.0..v2.1.0
[2.0.1]: https://github.com/OXID-eSales/media-library-module/compare/v2.0.0..v2.0.1
[2.0.0]: https://github.com/OXID-eSales/media-library-module/compare/v1.0.0..v2.0.0
[1.0.0]: https://github.com/OXID-eSales/media-library-module/compare/f18ab07..v1.0.0
