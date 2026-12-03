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

    public function testMoveMediaBetweenFolders(MediaLibraryAcceptanceTester $I): void
    {
        $I->wantToTest('Media can be moved into a folder, between folders and back to the root folder');

        $firstFolder = 'firstfolder';
        $secondFolder = 'secondfolder';
        $root = Translator::translate('DD_MEDIA_BREADCRUMB_ROOT');

        $I->loginAdmin();
        $I->openMediaLibrary()
            ->createDirectory($firstFolder)
            ->createDirectory($secondFolder)
            ->switchToUploadTab()
            ->uploadImage($this->testImage)
            ->switchToMediaListTab();

        $I->selectMediaByName($firstFolder)
            ->seeMoveButtonDisabled();

        $I->selectMediaByName($this->searchImage)
            ->moveSelectedMediaTo($firstFolder)
            ->dontSeeMediaInList($this->searchImage);

        $I->openDirectory($firstFolder)
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->moveSelectedMediaTo($secondFolder)
            ->dontSeeMediaInList($this->searchImage);

        $I->levelUp()
            ->openDirectory($secondFolder)
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->moveSelectedMediaTo($root)
            ->dontSeeMediaInList($this->searchImage);

        $I->levelUp()
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->moveSelectedMediaTo($firstFolder)
            ->openDirectory($firstFolder)
            ->dragMediaToLevelUp($this->searchImage)
            ->dontSeeMediaInList($this->searchImage);

        $I->levelUp()
            ->seeMediaInList($this->searchImage)
            ->selectMediaByName($this->searchImage)
            ->deleteSelectedMedia();

        foreach ([$firstFolder, $secondFolder] as $folder) {
            $I->selectMediaByName($folder)
                ->tryToDeleteSelectedMedia()
                ->dontSeeMediaInList($folder);
        }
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
