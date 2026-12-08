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
use Spryker\Zed\Oauth\Business\Builder\CustomerIdentityProviderGrantTypeBuilder;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin;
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
 * @group CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPluginTest
 * Add your own group annotations below this line
 */
class CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPluginTest extends Unit
{
    protected const string GLUE_STOREFRONT_API_APPLICATION = 'GLUE_STOREFRONT_API_APPLICATION';

    /**
     * @return array<string, array{string, string|null, bool}>
     */
    public static function applicabilityDataProvider(): array
    {
        return [
            'identity provider grant from the Storefront API' => [OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, static::GLUE_STOREFRONT_API_APPLICATION, true],
            'identity provider grant from the Backend API' => [OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, 'GLUE_BACKEND_API_APPLICATION', false],
            'identity provider grant without application' => [OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, null, false],
            'password grant from the Storefront API' => [OauthConfig::GRANT_TYPE_PASSWORD, static::GLUE_STOREFRONT_API_APPLICATION, false],
        ];
    }

    /**
     * @dataProvider applicabilityDataProvider
     */
    public function testGivenAGrantTypeAndApplicationWhenCheckingApplicabilityThenOnlyTheStorefrontApiIdentityProviderGrantApplies(
        string $grantType,
        ?string $requestApplication,
        bool $expectedIsApplicable
    ): void {
        // Act
        $isApplicable = (new CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin())->isApplicable(
            (new OauthRequestTransfer())->setGrantType($grantType),
            (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($requestApplication),
        );

        // Assert
        $this->assertSame($expectedIsApplicable, $isApplicable);
    }

    public function testWhenGettingTheConfigurationThenTheCustomerIdentityProviderGrantBuilderIsReturned(): void
    {
        // Act
        $oauthGrantTypeConfigurationTransfer = (new CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin())->getGrantTypeConfiguration();

        // Assert
        $this->assertSame(OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, $oauthGrantTypeConfigurationTransfer->getIdentifier());
        $this->assertSame(CustomerIdentityProviderGrantTypeBuilder::class, $oauthGrantTypeConfigurationTransfer->getBuilderFullyQualifiedClassName());
    }
}
