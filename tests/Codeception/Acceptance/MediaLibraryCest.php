<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Codeception\Acceptance;

use Codeception\Attribute\Group;
use OxidEsales\Codeception\Module\Translation\Translator;
use OxidEsales\MediaLibrary\Tests\Codeception\Step\MediaLibraryAcceptanceTester;

/**
 * @todo-high should be splitted to multiple Cests, each testing its own functionality group
 */
#[Group('ddoemedialibrary')]
final class MediaLibraryCest
{
    private string $testImage = 'dummy.png';
    private string $searchImage = 'dummy';
    private const TEST_IMAGES = [
        'dummy.png',
        'sample.png'
    ];

    public function testMediaLibraryAvailable(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Media library available and accessible');

        $I->loginAdmin();

        $I->openMediaLibrary();
    }

    public function testCreationAndRemovalOfDirectory(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Creation and remove directory.');

        $I->loginAdmin();

        $I->openMediaLibrary()
            ->createDirectory()
            ->deleteDirectory(2);
    }

    public function testUploadAndDeleteImageMainDirectory(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Upload and delete image in main directory');

        $I->loginAdmin();

        $I->openMediaLibrary()
            ->switchToUploadTab()
            ->uploadImage($this->testImage)
            ->switchToMediaListTab()
            ->deleteImage();
    }

    public function testUplaodAndSearchFunctionality(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Upload multiple image and test search functionality');

        $I->loginAdmin();

        $I->openMediaLibrary()
            ->switchToUploadTab();

        foreach ($this::TEST_IMAGES as $uploadImage) {
            $I->uploadImage($uploadImage);
        }

        $I->searchImage($this->searchImage)
            ->searchReset();

        for ($i = 0; $i < count($this::TEST_IMAGES); $i++) {
            $I->deleteImage();
        }
    }

    public function testUploadAndDeleteImageSubDirectory(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Upload and delete image in sub directory');

        $I->loginAdmin();

        $I->openMediaLibrary()
            ->createDirectory()
            ->moveInsideDirectory()
            ->switchToUploadTab()
            ->uploadImage($this->testImage)
            ->switchToMediaListTab()
            ->deleteImage()
            ->moveOutsideDirectory()
            ->deleteDirectory(1);
    }

    public function testMoveMediaIntoAndOutOfDirectory(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Media can be moved into a directory and back to the parent directory');

        $directory = 'movefolder';

        $I->loginAdmin();
        $I->openMediaLibrary()
            ->createDirectory($directory)
            ->switchToUploadTab()
            ->uploadImage($this->testImage)
            ->switchToMediaListTab()
            ->dontSeeParentDirectory();

        $I->dragMediaToDirectory($this->searchImage, $directory)
            ->dontSeeMediaInList($this->searchImage);

        $I->openDirectory($directory)
            ->seeMediaInList($this->searchImage)
            ->dragMediaToParentDirectory($this->searchImage)
            ->dontSeeMediaInList($this->searchImage);

        $I->openParentDirectory()
            ->dontSeeParentDirectory()
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->deleteSelectedMedia();

        $I->selectMediaByName($directory)
            ->tryToDeleteSelectedMedia()
            ->dontSeeMediaInList($directory);
    }

    public function testMoveMediaWithMoveDialog(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Media can be moved between directories and back to the root with the move dialog');

        $firstDirectory = 'dialogfirst';
        $secondDirectory = 'dialogsecond';
        $root = Translator::translate('DD_MEDIA_BREADCRUMB_ROOT');

        $I->loginAdmin();
        $I->openMediaLibrary()
            ->createDirectory($firstDirectory)
            ->createDirectory($secondDirectory)
            ->switchToUploadTab()
            ->uploadImage($this->testImage)
            ->switchToMediaListTab();

        $I->selectMediaByName($firstDirectory)
            ->seeMoveButtonDisabled();

        $I->selectMediaByName($this->searchImage)
            ->moveSelectedMediaTo($firstDirectory)
            ->dontSeeMediaInList($this->searchImage);

        $I->openDirectory($firstDirectory)
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->moveSelectedMediaTo($secondDirectory)
            ->dontSeeMediaInList($this->searchImage);

        $I->openParentDirectory()
            ->openDirectory($secondDirectory)
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->moveSelectedMediaTo($root)
            ->dontSeeMediaInList($this->searchImage);

        $I->openParentDirectory()
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->deleteSelectedMedia();

        $I->selectMediaByName($firstDirectory)
            ->tryToDeleteSelectedMedia()
            ->dontSeeMediaInList($firstDirectory);
        $I->selectMediaByName($secondDirectory)
            ->tryToDeleteSelectedMedia()
            ->dontSeeMediaInList($secondDirectory);
    }

    public function testBreadcrumbRootOpensRootDirectory(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Root in the breadcrumb of a directory opens the root directory');

        $directory = 'breadcrumbfolder';

        $I->loginAdmin();
        $I->openMediaLibrary()
            ->createDirectory($directory)
            ->dontSeeBreadcrumbRootLink();

        $I->openDirectory($directory)
            ->openRootDirectoryFromBreadcrumb()
            ->dontSeeParentDirectory()
            ->dontSeeBreadcrumbRootLink()
            ->seeMediaInList($directory);

        $I->selectMediaByName($directory)
            ->tryToDeleteSelectedMedia()
            ->dontSeeMediaInList($directory);
    }

    public function testAltTextFunctionality(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Alt text can be set, saved, and persists for a media item');

        $I->loginAdmin();
        $I->openMediaLibrary()
            ->switchToUploadTab()
            ->uploadImage($this->testImage)
            ->switchToMediaListTab()
            ->openFirstMediaDetails();

        $altText = 'Test alt text ' . uniqid();
        $I->fillAltText($altText)
            ->saveAltText();

        $I->waitForText(Translator::translate('DD_MEDIA_ALT_TEXT_SAVE_SUCCESS'), 5, '.dd-media-alttext-success');

        $I->seeAltText($altText)
            ->deleteImage();
    }

    public function testEmptyAltTextCanBeSaved(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Empty alt text can be saved and clears existing text');

        $I->loginAdmin();
        $I->openMediaLibrary()
            ->switchToUploadTab()
            ->uploadImage($this->testImage)
            ->switchToMediaListTab()
            ->openFirstMediaDetails();

        $I->fillAltText('')
            ->saveAltText();

        $I->waitForText(Translator::translate('DD_MEDIA_ALT_TEXT_SAVE_SUCCESS'), 5, '.dd-media-alttext-success');

        $I->seeAltText('')
            ->deleteImage();
    }

    public function testFallbackImageCannotBeDeleted(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('The configured fallback image cannot be deleted');

        $originalFallbackMediaId = $I->grabFallbackMediaId();

        $I->loginAdmin();
        $I->openMediaLibrary()
            ->switchToUploadTab()
            ->uploadImage($this->testImage);

        $uploadedMediaId = $I->grabSelectedMediaId();
        $I->setFallbackMediaId($uploadedMediaId);

        $I->reopenMediaLibrary()
            ->selectMediaById($uploadedMediaId)
            ->tryToDeleteSelectedMedia()
            ->seeDeletionBlockedMessage(
                sprintf(Translator::translate('DD_MEDIA_REMOVE_FALLBACK_ERR'), $uploadedMediaId)
            )
            ->seeMediaDetailsOf($uploadedMediaId);

        $I->seeInDatabase('ddmedia', ['OXID' => $uploadedMediaId]);

        $I->setFallbackMediaId($originalFallbackMediaId);

        $I->reopenMediaLibrary()
            ->selectMediaById($uploadedMediaId)
            ->deleteSelectedMedia();

        $I->dontSeeInDatabase('ddmedia', ['OXID' => $uploadedMediaId]);
    }
}
