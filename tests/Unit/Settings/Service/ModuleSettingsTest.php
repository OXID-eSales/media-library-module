<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\MediaLibrary\Tests\Unit\Settings\Service;

use OxidEsales\EshopCommunity\Internal\Framework\Module\Facade\ModuleSettingServiceInterface;
use OxidEsales\MediaLibrary\Module;
use OxidEsales\MediaLibrary\Settings\Service\ModuleSettings;
use OxidEsales\MediaLibrary\Settings\Service\ModuleSettingsInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\String\UnicodeString;

#[CoversClass(ModuleSettings::class)]
class ModuleSettingsTest extends TestCase
{
    #[Test]
    public function getAlternativeImageUrl(): void
    {
        $sut = $this->getSut(
            moduleSettingService: $settingService = $this->createMock(ModuleSettingServiceInterface::class)
        );

        $expectedResult = uniqid();
        $settingService->method('getString')
            ->willReturnMap([[
                ModuleSettings::SETTING_ALTERNATIVE_IMAGE_URL,
                Module::MODULE_ID,
                new UnicodeString(" {$expectedResult} "),
            ]]);

        $this->assertEquals($expectedResult, $sut->getAlternativeImageUrl());
    }

    #[Test]
    public function getAllowedExtensions(): void
    {
        $sut = $this->getSut(
            moduleSettingService: $settingService = $this->createMock(ModuleSettingServiceInterface::class)
        );

        $settingService->method('getString')
            ->willReturnMap([[
                ModuleSettings::SETTING_LIMITATIONS_ALLOWED_EXTENSIONS,
                Module::MODULE_ID,
                new UnicodeString(" jpg, gif, tar.gz "),
            ]]);

        $extensions = $sut->getAllowedExtensions();

        $this->assertSame(['jpg', 'gif', 'tar.gz'], $extensions);
    }

    private function getSut(
        ?ModuleSettingServiceInterface $moduleSettingService = null
    ): ModuleSettingsInterface {
        return new ModuleSettings(
            moduleSettingService: $moduleSettingService ?? $this->createStub(ModuleSettingServiceInterface::class),
        );
    }
}
