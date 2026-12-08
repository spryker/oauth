<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Oauth\Communication\Plugin\Oauth;

use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthGrantTypeConfigurationTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Spryker\Zed\Oauth\Business\Builder\UserIdentityProviderGrantTypeBuilder;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthRequestGrantTypeConfigurationProviderPluginInterface;

/**
 * @method \Spryker\Zed\Oauth\OauthConfig getConfig()
 * @method \Spryker\Zed\Oauth\Business\OauthFacadeInterface getFacade()
 */
class UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin extends AbstractPlugin implements OauthRequestGrantTypeConfigurationProviderPluginInterface
{
    /**
     * @uses \Spryker\Glue\GlueBackendApiApplication\Plugin\GlueApplication\ApplicationIdentifierRequestBuilderPlugin::GLUE_BACKEND_API_APPLICATION
     */
    protected const string GLUE_BACKEND_API_APPLICATION = 'GLUE_BACKEND_API_APPLICATION';

    /**
     * {@inheritDoc}
     * - Checks whether the requested grant type is {@link \Spryker\Zed\Oauth\OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER}.
     * - Checks whether the request comes from the Backend API application.
     *
     * @api
     */
    public function isApplicable(
        OauthRequestTransfer $oauthRequestTransfer,
        GlueAuthenticationRequestContextTransfer $glueAuthenticationRequestContextTransfer
    ): bool {
        return $oauthRequestTransfer->getGrantType() === OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER
            && $glueAuthenticationRequestContextTransfer->getRequestApplication() === static::GLUE_BACKEND_API_APPLICATION;
    }

    /**
     * {@inheritDoc}
     * - Returns the configuration of the `identity_provider` grant type for Back Office users.
     * - The grant executes {@link \Spryker\Zed\OauthExtension\Dependency\Plugin\OauthIdentityProviderAuthenticatorPluginInterface} plugin stack: the first applicable plugin proves the authorization code.
     * - The grant then executes {@link \Spryker\Zed\OauthExtension\Dependency\Plugin\OauthUserProviderPluginInterface} plugin stack of `OauthDependencyProvider::getOauthUserProviderPlugins()`
     *   to build the Back Office user from the proven identity only.
     *
     * @api
     */
    public function getGrantTypeConfiguration(): OauthGrantTypeConfigurationTransfer
    {
        return (new OauthGrantTypeConfigurationTransfer())
            ->setIdentifier(OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER)
            ->setBuilderFullyQualifiedClassName(UserIdentityProviderGrantTypeBuilder::class);
    }
}
