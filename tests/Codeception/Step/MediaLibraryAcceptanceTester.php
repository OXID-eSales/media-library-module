<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Codeception\Step;

use OxidEsales\Codeception\Module\Translation\Translator;
use OxidEsales\MediaLibrary\Tests\Codeception\Support\AcceptanceTester;

class MediaLibraryAcceptanceTester extends AcceptanceTester
{
    // phpcs:disable
    private string $createFolderButton = "//button[contains(@class, 'dd-media-folder-action')]";
    private string $createDirectoryModal = "//div[contains(@class, 'dd-modal-confirm') and contains(@style, 'display: block')]";
    private string $createDirectoryField = "//div[contains(@class, 'dd-modal-confirm')]//input[@name='prompt']";
    private string $directoryTitle = "oxid";
    private string $modalConfirmButton = "//div[contains(@class, 'modal-dialog')]//div[contains(@class, 'modal-footer')]//button[contains(@class, 'btn-primary')]";
    private string $uploadGrid = "//div[contains(@class, 'dz-clickable')]";
    private string $uploadHolder = "//input[@class='dz-hidden-input'][last()]";
    private string $mediaDetails = "//input[contains(@class, 'dd-media-details-input-url')]";
    private string $uploadTab = "//button[@data-bs-target='#mediaUpload']";
    private string $listTab = "//button[@data-bs-target='#mediaList']";
    private string $imageSelect = "//div[@class='dd-media-list']//div[contains(@class, 'dz-image-preview')]//a[contains(@class, 'dd-media-item')][1]";
    public string $mediaSearchField = '#mediaSearchField';
    private string $imageWrapper = "//div[@class='dd-media-list']//div[contains(@class, 'dd-media-item-preview')]";
    private string $removeImageButton = "//div[contains(@class, 'dd-media-list-toolbar')]//button[contains(@class, 'dd-media-remove-action')]";
    private string $removeImageConfirmButton = "//div[@class='modal-content']//button[contains(@class, 'btn-primary')]";
    private string $directorySelector = "//div[@class='dd-media-list']//div[contains(@class, 'dd-media-col')][%d]//a[contains(@class, 'dd-media-item')]";
    private string $removeDirectorySelector = "//div[@class='dd-media-list']//div[contains(@class, 'dd-media-col')][%d]//a[contains(@class, 'dd-media-item') and contains(@class, 'ui-droppable')]";
    private string $directoryLevelUp = "//div[contains(@class, 'dd-media-list-folder-up')]//button[contains(@class, 'dd-media-folder-up-action')]";
    private string $removeDirectoryButton = "//div[contains(@class, 'dd-media-list-toolbar')]//button[contains(@class, 'dd-media-remove-action')]";
    private string $removeDirectoryConfirmButton = "//div[@class='modal-content']//button[contains(@class, 'btn-primary')]";
    private string $searchFieldKeyUpScript = "document.querySelector('%s').dispatchEvent(new KeyboardEvent('keyup'));";
    private string $visibleImageSelect = "//div[contains(@class, 'dd-media-list-items')]//div[contains(@class, 'dd-media-col') and not(contains(@style, 'display: none')) and not(ancestor::div[contains(@class, 'dd-media-dz-helper')])]//a[contains(@class, 'dd-media-item') and not(contains(@class, 'dd-media-parent-item'))]";
    private string $mediaDetailsForm = "//form[contains(@class, 'dd-media-details-form')]";
    private string $mediaDetailsFormById = "//form[contains(@class, 'dd-media-details-form')][@data-media-id='%s']";
    private string $alertModalBody = "//div[contains(@class, 'dd-modal-confirm')]//div[contains(@class, 'modal-body')]";
    private string $alertModalOkButton = "//div[contains(@class, 'dd-modal-confirm')]//div[contains(@class, 'modal-footer')]//button[contains(@class, 'btn-primary')]";
    private string $mediaItemByName = "//div[contains(@class, 'dd-media-list-items')]//a[contains(@class, 'dd-media-item')][.//div[contains(@class, 'dd-media-item-label')]//span[starts-with(normalize-space(), '%s')]]";
    private string $parentFolderItem = "//div[contains(@class, 'dd-media-list-items')]//a[contains(@class, 'dd-media-parent-item')]";
    private string $moveButton = "//div[contains(@class, 'dd-media-list-toolbar')]//button[contains(@class, 'dd-media-move-action')]";
    private string $moveDialog = "//div[contains(@class, 'dd-media-move-dialog') and contains(@style, 'display: block')]";
    private string $moveDialogFolderOption = "//div[contains(@class, 'dd-media-move-dialog')]//select[@name='targetFolder']/option[starts-with(normalize-space(), '%s')]";
    private string $moveDialogConfirmButton = "//div[contains(@class, 'dd-media-move-dialog')]//button[contains(@class, 'dd-media-move-confirm')]";
    private string $breadcrumbRootLink = "//div[contains(@class, 'dd-media-list-breadcrumb')]//button[contains(@class, 'dd-media-breadcrumb-root-action')]";
    // phpcs:enable

    public function openMediaLibrary(): self
    {
        $I = $this;
        $I->selectNavigationFrame();
        $I->retryClick(Translator::translate('mxcustnews'));
        $I->retryClick(Translator::translate('DD_MEDIA_DIALOG'));

        $I->selectBaseFrame();
        $I->waitForAjax();

        $I->see(Translator::translate('DD_MEDIA_DIALOG'));
        $I->see(Translator::translate('DD_MEDIA_LIST'));
        $I->see(Translator::translate('DD_MEDIA_UPLOAD'));

        return $this;
    }

    /**
     * The media gallery menu entry stays expanded once the library has been opened,
     * so re-opening must not click the parent menu again (that would collapse it).
     */
    public function reopenMediaLibrary(): self
    {
        $I = $this;
        $I->selectNavigationFrame();
        $I->retryClick(Translator::translate('DD_MEDIA_DIALOG'));

        $I->selectBaseFrame();
        $I->waitForAjax();

        $I->see(Translator::translate('DD_MEDIA_LIST'));

        return $this;
    }

    public function createDirectory(string $directoryTitle = ''): self
    {
        $I = $this;
        $I->see(Translator::translate('DD_MEDIA_NEW_FOLDER'));

        $I->waitForElement($this->createFolderButton);
        $I->click($this->createFolderButton);
        $I->wait(0.3); // animation
        $I->waitForElement($this->createDirectoryModal);

        $I->fillField($this->createDirectoryField, $directoryTitle ?: $this->directoryTitle);
        $I->retryClick($this->modalConfirmButton);

        $I->waitForAjax();

        return $this;
    }

    public function moveInsideDirectory(): self
    {
        $I = $this;
        $locator = sprintf($this->directorySelector, 2);
        $I->doubleClick($locator);
        return $this;
    }

    public function moveOutsideDirectory(): self
    {
        $I = $this;
        $I->waitForElement($this->directoryLevelUp);

        // Check if button is enabled before clicking
        $isDisabled = $I->grabAttributeFrom($this->directoryLevelUp, 'disabled');
        if ($isDisabled === null) {
            $I->click($this->directoryLevelUp);
            $I->waitForAjax();
        }

        return $this;
    }

    public function openDirectory(string $directoryTitle): self
    {
        $I = $this;
        $locator = sprintf($this->mediaItemByName, $directoryTitle);
        $I->waitForElementVisible($locator);
        $I->doubleClick($locator);
        $I->waitForAjax();
        $I->waitForElementVisible($this->parentFolderItem);

        return $this;
    }

    public function openParentDirectory(): self
    {
        $I = $this;
        $I->waitForElementClickable($this->parentFolderItem);
        $I->click($this->parentFolderItem);
        $I->waitForAjax();
        $I->waitForElementNotVisible($this->parentFolderItem);

        return $this;
    }

    public function openRootDirectoryFromBreadcrumb(): self
    {
        $I = $this;
        $I->waitForElementClickable($this->breadcrumbRootLink);
        $I->click($this->breadcrumbRootLink);
        $I->waitForAjax();
        $I->waitForElementNotVisible($this->parentFolderItem);

        return $this;
    }

    public function dontSeeBreadcrumbRootLink(): self
    {
        $I = $this;
        $I->dontSeeElement($this->breadcrumbRootLink);

        return $this;
    }

    /**
     * Moves the selected media with the move dialog, the folder is chosen by the beginning of its name.
     */
    public function moveSelectedMediaTo(string $folderName): self
    {
        $I = $this;
        $I->waitForElementClickable($this->moveButton);
        $I->click($this->moveButton);
        $I->waitForElementVisible($this->moveDialog);

        $I->click(sprintf($this->moveDialogFolderOption, $folderName));
        $I->click($this->moveDialogConfirmButton);
        $I->waitForAjax();

        return $this;
    }

    public function seeMoveButtonDisabled(): self
    {
        $I = $this;
        $I->seeElement($this->moveButton, ['disabled' => true]);

        return $this;
    }

    public function dontSeeParentDirectory(): self
    {
        $I = $this;
        $I->dontSeeElement($this->parentFolderItem);

        return $this;
    }

    public function selectMediaByName(string $name): self
    {
        $I = $this;
        $locator = sprintf($this->mediaItemByName, $name);
        $I->waitForElementVisible($locator);
        $I->click($locator);

        return $this;
    }

    public function seeMediaInList(string $name): self
    {
        $I = $this;
        $I->waitForElementVisible(sprintf($this->mediaItemByName, $name));

        return $this;
    }

    public function dontSeeMediaInList(string $name): self
    {
        $I = $this;
        $I->waitForElementNotVisible(sprintf($this->mediaItemByName, $name));

        return $this;
    }

    public function dragMediaToDirectory(string $name, string $directoryTitle): self
    {
        $I = $this;
        $locator = sprintf($this->mediaItemByName, $name);
        $I->waitForElementVisible($locator);
        $I->dragAndDrop($locator, sprintf($this->mediaItemByName, $directoryTitle));
        $I->waitForAjax();

        return $this;
    }

    public function dragMediaToParentDirectory(string $name): self
    {
        $I = $this;
        $locator = sprintf($this->mediaItemByName, $name);
        $I->waitForElementVisible($locator);
        $I->dragAndDrop($locator, $this->parentFolderItem);
        $I->waitForAjax();

        return $this;
    }

    public function deleteDirectory(int $directoryNumber): self
    {
        $I = $this;
        $locator = sprintf($this->removeDirectorySelector, $directoryNumber);
        $I->waitForElement($locator);
        $I->click($locator);

        $I->click($this->removeDirectoryButton);
        $I->click($this->removeDirectoryConfirmButton);

        return $this;
    }

    public function switchToUploadTab(): self
    {
        $I = $this;
        $I->waitForElement($this->uploadTab);
        $I->retryClick($this->uploadTab);

        $I->see(strip_tags(Translator::translate('DD_MEDIA_DRAG_INFO')));
        $I->waitForElement($this->uploadGrid);

        return $this;
    }

    public function uploadImage(string $uploadImage): self
    {
        $I = $this;
        $I->attachFile($this->uploadHolder, $uploadImage);
        $I->waitForElement($this->uploadHolder);
        $I->waitForAjax();
        $I->waitForElementVisible($this->mediaDetails);

        return $this;
    }

    public function switchToMediaListTab(): self
    {
        $I = $this;
        $I->waitForElementClickable($this->listTab);
        $I->click($this->listTab);

        return $this;
    }

    public function searchImage(string $imageTitle = ''): self
    {
        $I = $this;
        $I->pressKey($this->mediaSearchField, $imageTitle);
        $I->waitForAjax();

        $script = sprintf($this->searchFieldKeyUpScript, $this->mediaSearchField);
        $I->executeJS($script);

        $I->seeNumberOfElements($this->imageWrapper, 1);

        return $this;
    }

    public function searchReset(): self
    {
        $I = $this;
        $I->fillField($this->mediaSearchField, '');
        $I->pressKey($this->mediaSearchField, '');
        $I->waitForAjax();
        $script = sprintf($this->searchFieldKeyUpScript, $this->mediaSearchField);
        $I->executeJS($script);

        return $this;
    }

    public function deleteImage(): self
    {
        $I = $this;
        $I->waitForElementVisible($this->imageSelect);
        $I->click($this->imageSelect);
        $I->waitForElementVisible($this->mediaDetails);

        $I->click($this->removeImageButton);
        $I->wait(0.3); // animation
        $I->waitForElementClickable($this->removeImageConfirmButton);
        $I->click($this->removeImageConfirmButton);
        $I->waitForElementNotVisible($this->mediaDetails);

        return $this;
    }

    public function selectMediaById(string $mediaId): self
    {
        $I = $this;
        $I->waitForElement($this->mediaSearchField);
        $I->fillField($this->mediaSearchField, $mediaId);
        $I->executeJS(sprintf($this->searchFieldKeyUpScript, $this->mediaSearchField));

        $I->waitForElementVisible($this->visibleImageSelect);
        $I->click($this->visibleImageSelect);

        return $this->seeMediaDetailsOf($mediaId);
    }

    public function grabSelectedMediaId(): string
    {
        $I = $this;
        $I->waitForElementVisible($this->mediaDetailsForm);

        return (string)$I->grabAttributeFrom($this->mediaDetailsForm, 'data-media-id');
    }

    public function tryToDeleteSelectedMedia(): self
    {
        $I = $this;
        $I->waitForElementClickable($this->removeImageButton);
        $I->click($this->removeImageButton);
        $I->wait(0.3); // animation
        $I->waitForElementClickable($this->removeImageConfirmButton);
        $I->click($this->removeImageConfirmButton);

        return $this;
    }

    public function deleteSelectedMedia(): self
    {
        $I = $this;
        $I->tryToDeleteSelectedMedia();
        $I->waitForElementNotVisible($this->mediaDetails);

        return $this;
    }

    public function seeDeletionBlockedMessage(string $message): self
    {
        $I = $this;
        $I->waitForText($message, 10, $this->alertModalBody);
        $I->waitForElementClickable($this->alertModalOkButton);
        $I->click($this->alertModalOkButton);
        $I->wait(0.3); // animation

        return $this;
    }

    public function seeMediaDetailsOf(string $mediaId): self
    {
        $I = $this;
        $I->waitForElement(sprintf($this->mediaDetailsFormById, $mediaId));

        return $this;
    }

    public function openFirstMediaDetails(): self
    {
        $I = $this;
        $I->waitForElement($this->imageSelect);
        $I->click($this->imageSelect);
        $I->waitForElement($this->mediaDetails);
        return $this;
    }

    public function fillAltText(string $altText): self
    {
        $I = $this;
        $langSelect = '//select[contains(@class, "dd-media-alttext-language")]';
        $I->waitForElementVisible($langSelect, 20);
        $I->selectOption($langSelect, [0]); // Select first language


        $spinner = '//div[contains(@class, "dd-alttext-spinner")]';
        if ($I->grabMultiple($spinner)) {
            $I->waitForElementNotVisible($spinner, 20);
        }

        $selector = '//div[contains(@class, "dd-media-alttext-inputs")]//input';
        $I->waitForElementVisible($selector, 20);
        $I->seeElement($selector);
        $I->fillField($selector, $altText);
        return $this;
    }

    public function saveAltText(): self
    {
        $I = $this;
        $I->click('//button[contains(@class, "dd-media-alttext-save-btn")]');
        return $this;
    }

    public function seeAltText(string $altText): self
    {
        $I = $this;
        $I->waitForElement('//div[contains(@class, "dd-media-alttext-inputs")]//input');
        $I->seeInField('//div[contains(@class, "dd-media-alttext-inputs")]//input', $altText);
        return $this;
    }
}
