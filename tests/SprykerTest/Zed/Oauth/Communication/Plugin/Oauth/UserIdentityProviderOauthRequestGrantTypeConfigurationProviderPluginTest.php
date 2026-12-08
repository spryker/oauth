<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Oauth\Communication\Plugin\Oauth;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Spryker\Zed\Oauth\Business\Builder\UserIdentityProviderGrantTypeBuilder;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin;
use Spryker\Zed\Oauth\OauthConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oauth
 * @group Communication
 * @group Plugin
 * @group Oauth
 * @group UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPluginTest
 * Add your own group annotations below this line
 */
class UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPluginTest extends Unit
{
    protected const string GLUE_BACKEND_API_APPLICATION = 'GLUE_BACKEND_API_APPLICATION';

    /**
     * @return array<string, array{string, string|null, bool}>
     */
    public static function applicabilityDataProvider(): array
    {
        return [
            'identity provider grant from the Backend API' => [OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, static::GLUE_BACKEND_API_APPLICATION, true],
            'identity provider grant from the Storefront API' => [OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, 'GLUE_STOREFRONT_API_APPLICATION', false],
            'identity provider grant without application' => [OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, null, false],
            'password grant from the Backend API' => [OauthConfig::GRANT_TYPE_PASSWORD, static::GLUE_BACKEND_API_APPLICATION, false],
        ];
    }

    /**
     * @dataProvider applicabilityDataProvider
     */
    public function testGivenAGrantTypeAndApplicationWhenCheckingApplicabilityThenOnlyTheBackendApiIdentityProviderGrantApplies(
        string $grantType,
        ?string $requestApplication,
        bool $expectedIsApplicable
    ): void {
        // Act
        $isApplicable = (new UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin())->isApplicable(
            (new OauthRequestTransfer())->setGrantType($grantType),
            (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($requestApplication),
        );

        // Assert
        $this->assertSame($expectedIsApplicable, $isApplicable);
    }

    public function testWhenGettingTheConfigurationThenTheUserIdentityProviderGrantBuilderIsReturned(): void
    {
        // Act
        $oauthGrantTypeConfigurationTransfer = (new UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin())->getGrantTypeConfiguration();

        // Assert
        $this->assertSame(OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, $oauthGrantTypeConfigurationTransfer->getIdentifier());
        $this->assertSame(UserIdentityProviderGrantTypeBuilder::class, $oauthGrantTypeConfigurationTransfer->getBuilderFullyQualifiedClassName());
    }
}
