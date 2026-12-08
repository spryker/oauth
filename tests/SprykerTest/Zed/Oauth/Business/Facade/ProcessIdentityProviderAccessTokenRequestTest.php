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
use Generated\Shared\Transfer\OauthScopeRequestTransfer;
use Generated\Shared\Transfer\OauthUserTransfer;
use Generated\Shared\Transfer\ResourceOwnerTransfer;
use Orm\Zed\Oauth\Persistence\SpyOauthClientQuery;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthIdentityProviderAuthenticatorPluginInterface;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthScopeProviderPluginInterface;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthUserProviderPluginInterface;
use SprykerTest\Zed\Oauth\OauthBusinessTester;

/**
 * The authenticator plugin is the only proof of the identity, so the user providers must get the proven resource owner only.
 *
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oauth
 * @group Business
 * @group Facade
 * @group ProcessIdentityProviderAccessTokenRequestTest
 * Add your own group annotations below this line
 */
class ProcessIdentityProviderAccessTokenRequestTest extends Unit
{
    protected const string CLIENT_IDENTIFIER = 'identity provider test client';

    protected const string CLIENT_SECRET = 'abc123';

    protected const string GLUE_STOREFRONT_API_APPLICATION = 'GLUE_STOREFRONT_API_APPLICATION';

    protected const string IDENTITY_PROVIDER = 'sso_api_keycloak';

    protected const string CODE = 'identity-provider-code';

    protected const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    protected const string REDIRECT_URI = 'https://shop.example.com/auth/callback';

    protected const string FORGED_USERNAME = 'forged@example.com';

    protected OauthBusinessTester $tester;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\OauthIdentityProviderAuthenticationRequestTransfer>
     */
    protected ArrayObject $authenticationRequests;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\OauthUserTransfer>
     */
    protected ArrayObject $userProviderRequests;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\OauthScopeRequestTransfer>
     */
    protected ArrayObject $scopeProviderRequests;

    protected function _before(): void
    {
        parent::_before();

        $this->authenticationRequests = new ArrayObject();
        $this->userProviderRequests = new ArrayObject();
        $this->scopeProviderRequests = new ArrayObject();

        SpyOauthClientQuery::create()
            ->filterByIdentifier(static::CLIENT_IDENTIFIER)
            ->findOneOrCreate()
            ->setName('identity provider test client')
            ->setSecret(password_hash(static::CLIENT_SECRET, PASSWORD_BCRYPT))
            ->setIsConfidential(true)
            ->save();

        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new CustomerIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_USER_PROVIDER, [$this->createUserProviderPlugin()]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_SCOPE_PROVIDER, [$this->createScopeProviderPlugin()]);
    }

    /**
     * A refresh never asks the identity provider, so a refresh token would keep a person signed in after the provider disabled them.
     */
    public function testGivenAProvenResourceOwnerWhenRequestingATokenThenAnAccessTokenWithoutARefreshTokenIsIssued(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(true, new ResourceOwnerTransfer());

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($this->createOauthRequestTransfer());

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
        $this->assertNotEmpty($oauthResponseTransfer->getAccessToken());
        $this->assertNull($oauthResponseTransfer->getRefreshToken());
        $this->assertCount(1, $this->userProviderRequests);
    }

    public function testGivenForgedUserFieldsInTheRequestWhenRequestingATokenThenTheUserProvidersGetOnlyTheProvenResourceOwner(): void
    {
        // Arrange
        $provenResourceOwnerTransfer = new ResourceOwnerTransfer();
        $this->haveAuthenticatorPlugin(true, $provenResourceOwnerTransfer);

        // Act
        $this->processAccessTokenRequest($this->createOauthRequestTransfer()->setUsername(static::FORGED_USERNAME)->setPassword('forged'));

        // Assert
        $oauthUserTransfer = $this->userProviderRequests[0];
        $this->assertEqualsCanonicalizing(
            [OauthUserTransfer::RESOURCE_OWNER, OauthUserTransfer::CLIENT_ID, OauthUserTransfer::CLIENT_NAME, OauthUserTransfer::GRANT_TYPE],
            array_keys($oauthUserTransfer->modifiedToArray(false, true)),
        );
        $this->assertEquals($provenResourceOwnerTransfer, $oauthUserTransfer->getResourceOwner());
        $this->assertSame(OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER, $oauthUserTransfer->getGrantType());
    }

    public function testGivenAFailedProofWhenRequestingATokenThenNoTokenIsIssuedAndNoUserIsLookedUp(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(false, null);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($this->createOauthRequestTransfer()->setUsername(static::FORGED_USERNAME));

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertEmpty($oauthResponseTransfer->getAccessToken());
        $this->assertCount(1, $this->authenticationRequests);
        $this->assertCount(0, $this->userProviderRequests);
    }

    public function testGivenASuccessfulProofWithoutResourceOwnerWhenRequestingATokenThenNoTokenIsIssuedAndNoUserIsLookedUp(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(true, null);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($this->createOauthRequestTransfer());

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertCount(1, $this->authenticationRequests);
        $this->assertCount(0, $this->userProviderRequests);
    }

    public function testGivenNoApplicableAuthenticatorWhenRequestingATokenThenNoTokenIsIssuedAndNoCodeIsProven(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(true, new ResourceOwnerTransfer(), false);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($this->createOauthRequestTransfer());

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertCount(0, $this->authenticationRequests);
        $this->assertCount(0, $this->userProviderRequests);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function requiredParameterDataProvider(): array
    {
        return [
            'identity provider' => [OauthRequestTransfer::IDENTITY_PROVIDER],
            'code' => [OauthRequestTransfer::CODE],
            'code verifier' => [OauthRequestTransfer::CODE_VERIFIER],
            'redirect URI' => [OauthRequestTransfer::IDENTITY_PROVIDER_REDIRECT_URI],
        ];
    }

    /**
     * @dataProvider requiredParameterDataProvider
     */
    public function testGivenAMissingParameterWhenRequestingATokenThenItIsRejectedWithoutProof(string $parameter): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(true, new ResourceOwnerTransfer());
        $oauthRequestTransfer = $this->createOauthRequestTransfer()->fromArray([$parameter => null], true);

        // Act
        $oauthResponseTransfer = $this->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertCount(0, $this->authenticationRequests);
    }

    public function testWhenRequestingATokenThenTheAuthenticatorGetsTheRequestAndTheScopeProvidersGetTheApplication(): void
    {
        // Arrange
        $this->haveAuthenticatorPlugin(true, new ResourceOwnerTransfer());

        // Act
        $this->processAccessTokenRequest($this->createOauthRequestTransfer());

        // Assert
        $oauthIdentityProviderAuthenticationRequestTransfer = $this->authenticationRequests[0];
        $this->assertSame(static::IDENTITY_PROVIDER, $oauthIdentityProviderAuthenticationRequestTransfer->getIdentityProvider());
        $this->assertSame(static::CODE, $oauthIdentityProviderAuthenticationRequestTransfer->getCode());
        $this->assertSame(static::CODE_VERIFIER, $oauthIdentityProviderAuthenticationRequestTransfer->getCodeVerifier());
        $this->assertSame(static::REDIRECT_URI, $oauthIdentityProviderAuthenticationRequestTransfer->getRedirectUri());
        $this->assertSame(static::GLUE_STOREFRONT_API_APPLICATION, $oauthIdentityProviderAuthenticationRequestTransfer->getRequestApplication());
        $this->assertSame(static::GLUE_STOREFRONT_API_APPLICATION, $this->scopeProviderRequests[0]->getRequestApplication());
    }

    protected function haveAuthenticatorPlugin(bool $isSuccessful, ?ResourceOwnerTransfer $provenResourceOwnerTransfer, bool $isApplicable = true): void
    {
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_IDENTITY_PROVIDER_AUTHENTICATOR, [
            new class ($isApplicable, $isSuccessful, $provenResourceOwnerTransfer, $this->authenticationRequests) implements OauthIdentityProviderAuthenticatorPluginInterface {
                /**
                 * @param \ArrayObject<int, \Generated\Shared\Transfer\OauthIdentityProviderAuthenticationRequestTransfer> $authenticationRequests
                 */
                public function __construct(
                    protected bool $isApplicable,
                    protected bool $isSuccessful,
                    protected ?ResourceOwnerTransfer $provenResourceOwnerTransfer,
                    protected ArrayObject $authenticationRequests,
                ) {
                }

                public function isApplicable(
                    OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
                ): bool {
                    return $this->isApplicable;
                }

                public function authenticate(
                    OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
                ): OauthIdentityProviderAuthenticationResponseTransfer {
                    $this->authenticationRequests->append($oauthIdentityProviderAuthenticationRequestTransfer);

                    return (new OauthIdentityProviderAuthenticationResponseTransfer())
                        ->setIsSuccessful($this->isSuccessful)
                        ->setResourceOwner($this->provenResourceOwnerTransfer);
                }
            },
        ]);
    }

    protected function createUserProviderPlugin(): OauthUserProviderPluginInterface
    {
        return new class ($this->userProviderRequests) implements OauthUserProviderPluginInterface {
            /**
             * @param \ArrayObject<int, \Generated\Shared\Transfer\OauthUserTransfer> $userProviderRequests
             */
            public function __construct(protected ArrayObject $userProviderRequests)
            {
            }

            public function getUser(OauthUserTransfer $oauthUserTransfer): OauthUserTransfer
            {
                $this->userProviderRequests->append(clone $oauthUserTransfer);

                return $oauthUserTransfer
                    ->setIsSuccess(true)
                    ->setUserIdentifier((string)json_encode(['customer_reference' => 'proven-customer']));
            }

            public function accept(OauthUserTransfer $oauthUserTransfer): bool
            {
                return $oauthUserTransfer->getGrantType() === OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER;
            }
        };
    }

    protected function createScopeProviderPlugin(): OauthScopeProviderPluginInterface
    {
        return new class ($this->scopeProviderRequests) implements OauthScopeProviderPluginInterface {
            /**
             * @param \ArrayObject<int, \Generated\Shared\Transfer\OauthScopeRequestTransfer> $scopeProviderRequests
             */
            public function __construct(protected ArrayObject $scopeProviderRequests)
            {
            }

            public function accept(OauthScopeRequestTransfer $oauthScopeRequestTransfer): bool
            {
                $this->scopeProviderRequests->append(clone $oauthScopeRequestTransfer);

                return false;
            }

            /**
             * @return array<\Generated\Shared\Transfer\OauthScopeTransfer>
             */
            public function getScopes(OauthScopeRequestTransfer $oauthScopeRequestTransfer): array
            {
                return [];
            }
        };
    }

    protected function processAccessTokenRequest(OauthRequestTransfer $oauthRequestTransfer): OauthResponseTransfer
    {
        return $this->tester->getLocator()->oauth()->facade()->processAccessTokenRequest($oauthRequestTransfer);
    }

    protected function createOauthRequestTransfer(): OauthRequestTransfer
    {
        return (new OauthRequestTransfer())
            ->setGrantType(OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER)
            ->setClientId(static::CLIENT_IDENTIFIER)
            ->setClientSecret(static::CLIENT_SECRET)
            ->setIdentityProvider(static::IDENTITY_PROVIDER)
            ->setCode(static::CODE)
            ->setCodeVerifier(static::CODE_VERIFIER)
            ->setIdentityProviderRedirectUri(static::REDIRECT_URI)
            ->setGlueAuthenticationRequestContext(
                (new GlueAuthenticationRequestContextTransfer())->setRequestApplication(static::GLUE_STOREFRONT_API_APPLICATION),
            );
    }
}
