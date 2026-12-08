<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Oauth\Business\Facade;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\OauthIdentityProviderAuthenticationRequestTransfer;
use Generated\Shared\Transfer\OauthIdentityProviderAuthenticationResponseTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Generated\Shared\Transfer\OauthUserTransfer;
use Generated\Shared\Transfer\ResourceOwnerTransfer;
use Orm\Zed\Oauth\Persistence\SpyOauthClientQuery;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthIdentityProviderAuthenticatorPluginInterface;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthUserProviderPluginInterface;
use SprykerTest\Zed\Oauth\OauthBusinessTester;

/**
 * The Backend API grant gives the proven resource owner to the Back Office user stack only, and the Storefront API grant
 * to the customer stack only: a code of one API never reaches the users of the other.
 *
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oauth
 * @group Business
 * @group Facade
 * @group ProcessBackendIdentityProviderAccessTokenRequestTest
 * Add your own group annotations below this line
 */
class ProcessBackendIdentityProviderAccessTokenRequestTest extends Unit
{
    protected const string CLIENT_IDENTIFIER = 'identity provider test client';

    protected const string CLIENT_SECRET = 'abc123';

    protected const string GLUE_BACKEND_API_APPLICATION = 'GLUE_BACKEND_API_APPLICATION';

    protected const string GLUE_STOREFRONT_API_APPLICATION = 'GLUE_STOREFRONT_API_APPLICATION';

    protected const string FORGED_USERNAME = 'admin@spryker.com';

    protected OauthBusinessTester $tester;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\OauthUserTransfer>
     */
    protected ArrayObject $customerUserProviderRequests;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\OauthUserTransfer>
     */
    protected ArrayObject $backOfficeUserProviderRequests;

    protected function _before(): void
    {
        parent::_before();

        $this->customerUserProviderRequests = new ArrayObject();
        $this->backOfficeUserProviderRequests = new ArrayObject();

        SpyOauthClientQuery::create()
            ->filterByIdentifier(static::CLIENT_IDENTIFIER)
            ->findOneOrCreate()
            ->setName('identity provider test client')
            ->setSecret(password_hash(static::CLIENT_SECRET, PASSWORD_BCRYPT))
            ->setIsConfidential(true)
            ->save();

        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin(),
            new UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_USER_PROVIDER, [$this->createUserProviderPlugin($this->customerUserProviderRequests)]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_USER_PROVIDER, [$this->createUserProviderPlugin($this->backOfficeUserProviderRequests)]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_SCOPE_PROVIDER, []);
    }

    public function testGivenAProvenResourceOwnerOfABackendApiRequestWhenRequestingATokenThenOnlyTheBackOfficeUserProvidersGetIt(): void
    {
        // Arrange
        $provenResourceOwnerTransfer = new ResourceOwnerTransfer();
        $this->haveAuthenticatorPlugin(true, $provenResourceOwnerTransfer);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($this->createOauthRequestTransfer(static::GLUE_BACKEND_API_APPLICATION));

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertNull($oauthResponseTransfer->getRefreshToken());
        $this->assertCount(1, $this->backOfficeUserProviderRequests);
        $this->assertCount(0, $this->customerUserProviderRequests);
        $this->assertEquals($provenResourceOwnerTransfer, $this->backOfficeUserProviderRequests[0]->getResourceOwner());
    }

    public function testGivenAForgedUsernameInABackendApiRequestWhenRequestingATokenThenTheUserProvidersGetOnlyTheProvenResourceOwner(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(true, new ResourceOwnerTransfer());

        // Act
        $this->processAccessTokenRequest(
            $this->createOauthRequestTransfer(static::GLUE_BACKEND_API_APPLICATION)->setUsername(static::FORGED_USERNAME)->setPassword('forged'),
        );

        // Assert
        $this->assertEqualsCanonicalizing(
            [OauthUserTransfer::RESOURCE_OWNER, OauthUserTransfer::CLIENT_ID, OauthUserTransfer::CLIENT_NAME, OauthUserTransfer::GRANT_TYPE],
            array_keys($this->backOfficeUserProviderRequests[0]->modifiedToArray(false, true)),
        );
    }

    public function testGivenAFailedProofOfABackendApiRequestWhenRequestingATokenThenNoTokenIsIssuedAndNoUserIsLookedUp(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(false, null);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($this->createOauthRequestTransfer(static::GLUE_BACKEND_API_APPLICATION));

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertCount(0, $this->backOfficeUserProviderRequests);
        $this->assertCount(0, $this->customerUserProviderRequests);
    }

    public function testGivenAProvenResourceOwnerOfAStorefrontApiRequestWhenRequestingATokenThenTheBackOfficeUserProvidersAreNotAsked(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(true, new ResourceOwnerTransfer());

        // Act
        $this->processAccessTokenRequest($this->createOauthRequestTransfer(static::GLUE_STOREFRONT_API_APPLICATION));

        // Assert
        $this->assertCount(1, $this->customerUserProviderRequests);
        $this->assertCount(0, $this->backOfficeUserProviderRequests);
    }

    protected function haveAuthenticatorPlugin(bool $isSuccessful, ?ResourceOwnerTransfer $provenResourceOwnerTransfer): void
    {
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_IDENTITY_PROVIDER_AUTHENTICATOR, [
            new class ($isSuccessful, $provenResourceOwnerTransfer) implements OauthIdentityProviderAuthenticatorPluginInterface {
                public function __construct(
                    protected bool $isSuccessful,
                    protected ?ResourceOwnerTransfer $provenResourceOwnerTransfer,
                ) {
                }

                public function isApplicable(
                    OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
                ): bool {
                    return true;
                }

                public function authenticate(
                    OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
                ): OauthIdentityProviderAuthenticationResponseTransfer {
                    return (new OauthIdentityProviderAuthenticationResponseTransfer())
                        ->setIsSuccessful($this->isSuccessful)
                        ->setResourceOwner($this->provenResourceOwnerTransfer);
                }
            },
        ]);
    }

    /**
     * @param \ArrayObject<int, \Generated\Shared\Transfer\OauthUserTransfer> $receivedRequests
     */
    protected function createUserProviderPlugin(ArrayObject $receivedRequests): OauthUserProviderPluginInterface
    {
        return new class ($receivedRequests) implements OauthUserProviderPluginInterface {
            /**
             * @param \ArrayObject<int, \Generated\Shared\Transfer\OauthUserTransfer> $receivedRequests
             */
            public function __construct(protected ArrayObject $receivedRequests)
            {
            }

            public function getUser(OauthUserTransfer $oauthUserTransfer): OauthUserTransfer
            {
                $this->receivedRequests->append(clone $oauthUserTransfer);

                return $oauthUserTransfer
                    ->setIsSuccess(true)
                    ->setUserIdentifier((string)json_encode(['id_user' => 1]));
            }

            public function accept(OauthUserTransfer $oauthUserTransfer): bool
            {
                return $oauthUserTransfer->getGrantType() === OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER;
            }
        };
    }

    protected function processAccessTokenRequest(OauthRequestTransfer $oauthRequestTransfer): OauthResponseTransfer
    {
        return $this->tester->getLocator()->oauth()->facade()->processAccessTokenRequest($oauthRequestTransfer);
    }

    protected function createOauthRequestTransfer(string $requestApplication): OauthRequestTransfer
    {
        return (new OauthRequestTransfer())
            ->setGrantType(OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER)
            ->setClientId(static::CLIENT_IDENTIFIER)
            ->setClientSecret(static::CLIENT_SECRET)
            ->setIdentityProvider('sso_backend_api_keycloak')
            ->setCode('identity-provider-code')
            ->setCodeVerifier('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk')
            ->setIdentityProviderRedirectUri('https://admin-tool.example.com/auth/callback')
            ->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())->setRequestApplication($requestApplication),
            );
    }
}
