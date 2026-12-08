<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Oauth\Business\Builder;

use DateInterval;
use Spryker\Zed\Kernel\Business\FactoryResolverAwareTrait;
use Spryker\Zed\Oauth\Business\Grant\IdentityProviderGrantType;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeBuilderInterface;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface;
use Spryker\Zed\Oauth\Business\Model\League\RepositoryBuilderInterface;

/**
 * @method \Spryker\Zed\Oauth\Business\OauthBusinessFactory getFactory()
 */
class UserIdentityProviderGrantTypeBuilder implements GrantTypeBuilderInterface
{
    use FactoryResolverAwareTrait;

    public function buildGrant(RepositoryBuilderInterface $repositoryBuilder, DateInterval $refreshTokenTTL): GrantTypeInterface
    {
        $identityProviderGrantType = new IdentityProviderGrantType($this->getFactory()->getOauthIdentityProviderAuthenticatorPlugins());
        $identityProviderGrantType->setUserRepository($repositoryBuilder->createOauthUserRepository());

        return $identityProviderGrantType;
    }
}
