<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oauth\Business;

use Codeception\Test\Unit;
use DateTimeImmutable;
use Generated\Shared\Transfer\CustomerIdentifierTransfer;
use Generated\Shared\Transfer\OauthAccessTokenValidationRequestTransfer;
use Generated\Shared\Transfer\OauthClientTransfer;
use Generated\Shared\Transfer\OauthGrantTypeConfigurationTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthScopeTransfer;
use Generated\Shared\Transfer\OauthUserTransfer;
use Generated\Shared\Transfer\UserIdentifierTransfer;
use Orm\Zed\Oauth\Persistence\SpyOauthClient;
use Orm\Zed\Oauth\Persistence\SpyOauthClientQuery;
use Orm\Zed\OauthRevoke\Persistence\SpyOauthRefreshToken;
use Spryker\Shared\Config\Config;
use Spryker\Shared\Oauth\OauthConstants;
use Spryker\Zed\Kernel\Business\AbstractFacade;
use Spryker\Zed\Oauth\Business\Model\League\Grant\PasswordGrantType;
use Spryker\Zed\Oauth\Business\Model\League\Grant\PasswordGrantTypeBuilder;
use Spryker\Zed\Oauth\Business\Model\League\Grant\UserPasswordGrantTypeBuilder;
use Spryker\Zed\Oauth\Business\OauthBusinessFactory;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthGrantTypeConfigurationProviderPluginInterface;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthRequestGrantTypeConfigurationProviderPluginInterface;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthUserProviderPluginInterface;
use Spryker\Zed\OauthRevoke\Communication\Plugin\Oauth\OauthExpiredRefreshTokenRemoverPlugin;
use Spryker\Zed\OauthRevoke\Communication\Plugin\Oauth\OauthRefreshTokenPersistencePlugin;
use Spryker\Zed\OauthRevoke\Communication\Plugin\Oauth\OauthRefreshTokenReaderPlugin;
use Spryker\Zed\OauthRevoke\Communication\Plugin\Oauth\OauthRefreshTokenSaverPlugin;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oauth
 * @group Business
 * @group Facade
 * @group OauthFacadeTest
 * Add your own group annotations below this line
 */
class OauthFacadeTest extends Unit
{
    /**
     * @var \SprykerTest\Zed\Oauth\OauthBusinessTester
     */
    protected $tester;

    /**
     * @var \Generated\Shared\Transfer\CustomerTransfer
     */
    protected $customerTransfer;

    /**
     * @var string
     */
    protected const CLIENT_IDENTIFIER = 'test client';

    /**
     * @var string
     */
    protected const CLIENT_SECRET = 'abc123';

    /**
     * @var string
     */
    protected const FAKE_USERNAME_BACKEND_API = 'harald@spryker.com';

    /**
     * @var string
     */
    protected const FAKE_USERNAME_STOREFRONT_API = 'spencor.hopkin@spryker.com';

    /**
     * @var string
     */
    protected const FAKE_USERNAME_INVALID = 'fake@spryker.com';

    /**
     * @var string
     */
    protected const GLUE_STOREFRONT_API_APPLICATION = 'GLUE_STOREFRONT_API_APPLICATION';

    /**
     * @var string
     */
    protected const GLUE_BACKEND_API_APPLICATION = 'GLUE_BACKEND_API_APPLICATION';

    /**
     * @var string
     */
    protected const IDENTIFIER_PASSWORD = 'password';

    protected const string CLIENT_SECRET_WRONG = 'abc1232';

    protected const string ERROR_TYPE_INVALID_CLIENT = 'invalid_client';

    protected const string ERROR_TYPE_INVALID_GRANT = 'invalid_grant';

    protected const string USERNAME = 'spencor.hopkin@spryker.com';

    protected const string PASSWORD_WITH_SURROUNDING_SPACES = '  change123  ';

    public function setUp(): void
    {
        parent::setUp();

        $this->customerTransfer = $this->tester->haveCustomer();
    }

    public function testAccessTokenShouldReturnSuccessWhenValid(): void
    {
        $this->createTestClient();
        $this->setUserProviderPluginMock();
        $this->setGrantTypeConfigurationProviderPluginMock();

        $oauthRequestTransfer = $this->createOauthRequestTransfer();
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        $this->assertTrue($oauthResponseTransfer->getIsValid());
    }

    public function testGivenConfidentialClientWhenAccessTokenIsRequestedWithWrongSecretThenInvalidClientErrorIsReturned(): void
    {
        // Arrange
        $this->createTestClient();
        $this->setUserProviderPluginMock();
        $this->setGrantTypeConfigurationProviderPluginMock();
        $oauthRequestTransfer = $this->createOauthRequestTransfer()->setClientSecret(static::CLIENT_SECRET_WRONG);

        // Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertSame(static::ERROR_TYPE_INVALID_CLIENT, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
    }

    public function testGivenConfidentialClientWhenAccessTokenIsRequestedWithoutSecretThenErrorIsReturned(): void
    {
        // Arrange
        $this->createTestClient();
        $this->setUserProviderPluginMock();
        $this->setGrantTypeConfigurationProviderPluginMock();
        $oauthRequestTransfer = $this->createOauthRequestTransfer()->setClientSecret(null);

        // Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertNotNull($oauthResponseTransfer->getError());
    }

    public function testGivenPasswordWithSurroundingSpacesWhenAccessTokenIsRequestedThenUserProviderGetsUnchangedCredentials(): void
    {
        // Arrange
        $this->createTestClient();
        $this->setCredentialsCheckingUserProviderPluginMock(static::USERNAME, static::PASSWORD_WITH_SURROUNDING_SPACES);
        $this->setGrantTypeConfigurationProviderPluginMock();
        $oauthRequestTransfer = $this->createOauthRequestTransfer()->setUsername(static::USERNAME)->setPassword(static::PASSWORD_WITH_SURROUNDING_SPACES);

        // Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
    }

    public function testGivenEmptyPasswordWhenAccessTokenIsRequestedThenInvalidGrantErrorIsReturned(): void
    {
        // Arrange
        $this->createTestClient();
        $this->setUserProviderPluginMock(false);
        $this->setGrantTypeConfigurationProviderPluginMock();
        $oauthRequestTransfer = $this->createOauthRequestTransfer()->setPassword('');

        // Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
        $this->assertSame(static::ERROR_TYPE_INVALID_GRANT, $oauthResponseTransfer->getErrorOrFail()->getErrorType());
    }

    public function testValidateAccessTokenShouldSuccessWithValidToken(): void
    {
        $this->createTestClient();
        $this->setUserProviderPluginMock();
        $this->setGrantTypeConfigurationProviderPluginMock();

        $oauthRequestTransfer = $this->createOauthRequestTransfer();
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        $oauthAccessTokenValidationRequestTransfer = new OauthAccessTokenValidationRequestTransfer();
        $oauthAccessTokenValidationRequestTransfer
            ->setAccessToken($oauthResponseTransfer->getAccessToken())
            ->setType('Bearer');

        $oauthAccessTokenValidationResponseTransfer = $this->getOauthFacade()
            ->validateAccessToken($oauthAccessTokenValidationRequestTransfer);

        $this->assertTrue($oauthAccessTokenValidationResponseTransfer->getIsValid());
    }

    public function testValidateAccessTokenShouldFailedWithInValidToken(): void
    {
        $oauthAccessTokenValidationRequestTransfer = new OauthAccessTokenValidationRequestTransfer();
        $oauthAccessTokenValidationRequestTransfer
            ->setAccessToken('wrong')
            ->setType('Bearer');

        $oauthAccessTokenValidationResponseTransfer = $this->getOauthFacade()
            ->validateAccessToken($oauthAccessTokenValidationRequestTransfer);

        $this->assertFalse($oauthAccessTokenValidationResponseTransfer->getIsValid());
    }

    public function testSaveScopeShouldPersist(): void
    {
        $oauthScopeTransfer = (new OauthScopeTransfer())
            ->setIdentifier('identifier')
            ->setDescription('test scope');

        $oauthScopeTransfer = $this->getOauthFacade()->saveScope($oauthScopeTransfer);

        $this->assertNotEmpty($oauthScopeTransfer->getIdOauthScope());
    }

    public function testSaveClientShouldPersist(): void
    {
        $oauthClientTransfer = (new OauthClientTransfer())
            ->setIdentifier('identifier')
            ->setName('client name')
            ->setSecret('secret')
            ->setIsConfidential(true)
            ->setRedirectUri('url');

        $oauthClientTransfer = $this->getOauthFacade()->saveClient($oauthClientTransfer);

        $this->assertNotEmpty($oauthClientTransfer->getIdOauthClient());
    }

    public function testFindClientByIdentifier(): void
    {
        $oauthClientTransfer = (new OauthClientTransfer())
            ->setIdentifier('identifier')
            ->setName('client name')
            ->setSecret('secret')
            ->setIsConfidential(true)
            ->setRedirectUri('url');

        $this->getOauthFacade()->saveClient($oauthClientTransfer);

        $oauthClientTransfer = $this->getOauthFacade()->findClientByIdentifier($oauthClientTransfer);

        $this->assertNotNull($oauthClientTransfer);
    }

    public function testGivenPublicClientWithoutSecretWhenUpdateClientIsCalledThenNameAndRedirectUriAreUpdatedAndSecretStaysEmpty(): void
    {
        // Arrange
        $clientIdentifier = $this->haveOauthClient(null, false);

        // Act
        $updatedOauthClientTransfer = $this->getOauthFacade()->updateClient(
            (new OauthClientTransfer())
                ->setIdentifier($clientIdentifier)
                ->setName('renamed client')
                ->setRedirectUri('https://renamed.example.com/callback'),
        );

        // Assert
        $this->assertNotNull($updatedOauthClientTransfer);
        $oauthClientEntity = SpyOauthClientQuery::create()->findOneByIdentifier($clientIdentifier);
        $this->assertSame('renamed client', $oauthClientEntity->getName());
        $this->assertSame('https://renamed.example.com/callback', $oauthClientEntity->getRedirectUri());
        $this->assertNull($oauthClientEntity->getSecret());
        $this->assertFalse($oauthClientEntity->getIsConfidential());
    }

    public function testGivenConfidentialClientWhenUpdateClientIsCalledWithoutSecretThenStoredSecretIsKept(): void
    {
        // Arrange
        $secretHash = password_hash(static::CLIENT_SECRET, PASSWORD_BCRYPT);
        $clientIdentifier = $this->haveOauthClient($secretHash, true);

        // Act
        $this->getOauthFacade()->updateClient(
            (new OauthClientTransfer())->setIdentifier($clientIdentifier)->setName('renamed client'),
        );

        // Assert
        $oauthClientEntity = SpyOauthClientQuery::create()->findOneByIdentifier($clientIdentifier);
        $this->assertSame('renamed client', $oauthClientEntity->getName());
        $this->assertSame('https://client.example.com/callback', $oauthClientEntity->getRedirectUri());
        $this->assertSame($secretHash, $oauthClientEntity->getSecret());
        $this->assertTrue($oauthClientEntity->getIsConfidential());
    }

    public function testGivenUnknownIdentifierWhenUpdateClientIsCalledThenNullIsReturnedAndNoClientIsCreated(): void
    {
        // Arrange
        $clientIdentifier = sprintf('unknown-client-%s', uniqid());

        // Act
        $updatedOauthClientTransfer = $this->getOauthFacade()->updateClient(
            (new OauthClientTransfer())->setIdentifier($clientIdentifier)->setName('client name'),
        );

        // Assert
        $this->assertNull($updatedOauthClientTransfer);
        $this->assertSame(0, SpyOauthClientQuery::create()->filterByIdentifier($clientIdentifier)->count());
    }

    public function testFindScopeByIdentifier(): void
    {
        $oauthScopeTransfer = (new OauthScopeTransfer())
            ->setIdentifier('identifier')
            ->setDescription('test scope');

        $this->getOauthFacade()->saveScope($oauthScopeTransfer);

        $oauthScopeTransfer = $this->getOauthFacade()->findScopeByIdentifier($oauthScopeTransfer);

        $this->assertNotEmpty($oauthScopeTransfer->getIdOauthScope());
    }

    public function testFindScopesByIdentifiers(): void
    {
        $identifiers = ['identifier', 'test_identifier'];

        $this->getOauthFacade()->saveScope(
            (new OauthScopeTransfer())
            ->setIdentifier($identifiers[0])
            ->setDescription('scope'),
        );

        $this->getOauthFacade()->saveScope(
            (new OauthScopeTransfer())
                ->setIdentifier($identifiers[1])
                ->setDescription('test scope'),
        );

        $oauthScopeTransfers = $this->getOauthFacade()->getScopesByIdentifiers($identifiers);

        foreach ($oauthScopeTransfers as $oauthScopeTransfer) {
            $this->assertNotEmpty($oauthScopeTransfer->getIdOauthScope());
        }
    }

    public function testRevokeRefreshTokenShouldSuccessWithValidToken(): void
    {
        // Arrange
        $this->createTestClient();
        $this->tester->deleteAllOauthRefreshTokens();
        $this->setOauthDependencies();
        $this->setUserProviderPluginMock();
        $customerTransfer = $this->tester->createCustomerTransfer();
        $oauthResponseTransfer = $this->tester->haveAuthorizationToGlue($customerTransfer, null, static::CLIENT_IDENTIFIER, static::CLIENT_SECRET);

        $revokeRefreshTokenRequestTransfer = $this->tester->createRevokeRefreshTokenRequestTransfer(
            $oauthResponseTransfer->getCustomerReference(),
            $oauthResponseTransfer->getRefreshToken(),
        );

        // Act
        $revokerRefreshTokenResponseTransfer = $this->getOauthFacade()->revokeRefreshToken($revokeRefreshTokenRequestTransfer);

        // Assert
        $this->assertTrue($revokerRefreshTokenResponseTransfer->getIsSuccessful());
    }

    public function testRevokeRefreshTokenShouldFailedWithInvalidToken(): void
    {
        // Arrange
        $this->createTestClient();
        $revokeRefreshTokenRequestTransfer = $this->tester->createRevokeRefreshTokenRequestTransfer(
            $this->tester->haveCustomer()->getCustomerReference(),
            'test',
        );

        // Act
        $revokerRefreshTokenResponseTransfer = $this->getOauthFacade()->revokeRefreshToken($revokeRefreshTokenRequestTransfer);

        // Assert
        $this->assertFalse($revokerRefreshTokenResponseTransfer->getIsSuccessful());
    }

    public function testRevokeRefreshTokensShouldSuccessWithValidCustomer(): void
    {
        // Arrange
        $revokeRefreshTokenRequestTransfer = $this->tester->createRevokeRefreshTokenRequestTransfer(
            $this->tester->haveCustomer()->getCustomerReference(),
        );

        // Act
        $revokerRefreshTokenResponseTransfer = $this->getOauthFacade()->revokeAllRefreshTokens($revokeRefreshTokenRequestTransfer);

        // Assert
        $this->assertTrue($revokerRefreshTokenResponseTransfer->getIsSuccessful());
    }

    /**
     * @return array
     */
    public function dependencyOfRefreshTokenRetentionIntervalAndRefreshTokenExpiresAtDateToRefreshTokenCountDataProvider()
    {
        return [
            ['P100Y', '', 1],
            ['P10Y', '-10 years', 0],
            ['P2M', '', 1],
            ['P2M', '-2 month', 0],
            ['PT0M', '1 month', 1],
            ['PT0M', '', 0],
        ];
    }

    /**
     * @dataProvider dependencyOfRefreshTokenRetentionIntervalAndRefreshTokenExpiresAtDateToRefreshTokenCountDataProvider
     *
     * @param string $interval
     * @param string $expiresAt
     * @param int $matches
     *
     * @return void
     */
    public function testDeleteExpiredRefreshTokens(string $interval, string $expiresAt, int $matches): void
    {
        // Arrange
        $this->tester->deleteAllOauthRefreshTokens();
        $this->setOauthDependencies();
        $oauthConfigMock = $this->getOauthConfigMock();
        $oauthConfigMock->method('getRefreshTokenRetentionInterval')->willReturn($interval);

        $oauthClient = new SpyOauthClient();
        $oauthClient
            ->setName('test')
            ->setIdentifier('test')
            ->save();

        $expectedOauthRefreshToken = new SpyOauthRefreshToken();
        $expectedOauthRefreshToken
            ->setIdentifier('test')
            ->setUserIdentifier('test')
            ->setFkOauthClient($oauthClient->getIdentifier())
            ->setCustomerReference('test')
            ->setExpiresAt((new DateTimeImmutable($expiresAt))->format('Y-m-d H:i:s'))
            ->save();

        // Act
        $this->getOauthFacade($oauthConfigMock)->deleteExpiredRefreshTokens();

        // Assert
        $this->assertEquals($matches, $this->tester->getOauthRefreshTokensCount());
    }

    public function testAccessTokenShouldReturnSuccessWhenValidForBackendApi(): void
    {
        //Arrange
        $this->createTestClient();
        $this->setOauthUserProviderPluginMock(true);
        $this->setOauthRequestGrantTypeConfigurationProviderPluginMock(UserPasswordGrantTypeBuilder::class, static::IDENTIFIER_PASSWORD);
        $oauthRequestTransfer = $this->tester->createOauthRequestTransfer(
            static::FAKE_USERNAME_BACKEND_API,
            static::GLUE_BACKEND_API_APPLICATION,
            static::IDENTIFIER_PASSWORD,
        );

        //Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        //Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
    }

    public function testAccessTokenShouldReturnFailedWhenInvalidForBackendApi(): void
    {
        //Arrange
        $this->createTestClient();
        $this->setOauthUserProviderPluginMock(false);
        $this->setOauthRequestGrantTypeConfigurationProviderPluginMock(UserPasswordGrantTypeBuilder::class, static::IDENTIFIER_PASSWORD);
        $oauthRequestTransfer = $this->tester->createOauthRequestTransfer(
            static::FAKE_USERNAME_INVALID,
            static::GLUE_BACKEND_API_APPLICATION,
            static::IDENTIFIER_PASSWORD,
        );

        //Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        //Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testAccessTokenShouldReturnSuccessWhenValidForStorefrontApi(): void
    {
        //Arrange
        $this->createTestClient();
        $this->setUserProviderPluginMock(true);
        $this->setOauthRequestGrantTypeConfigurationProviderPluginMock(PasswordGrantTypeBuilder::class, static::IDENTIFIER_PASSWORD);
        $oauthRequestTransfer = $this->tester->createOauthRequestTransfer(
            static::FAKE_USERNAME_STOREFRONT_API,
            static::GLUE_STOREFRONT_API_APPLICATION,
            static::IDENTIFIER_PASSWORD,
        );

        //Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        //Assert
        $this->assertTrue($oauthResponseTransfer->getIsValid());
    }

    public function testAccessTokenShouldReturnFailedWhenInalidForStorefrontApi(): void
    {
        //Arrange
        $this->createTestClient();
        $this->setUserProviderPluginMock(false);
        $this->setOauthRequestGrantTypeConfigurationProviderPluginMock(PasswordGrantTypeBuilder::class, static::IDENTIFIER_PASSWORD);
        $oauthRequestTransfer = $this->tester->createOauthRequestTransfer(
            static::FAKE_USERNAME_INVALID,
            static::GLUE_STOREFRONT_API_APPLICATION,
            static::IDENTIFIER_PASSWORD,
        );

        //Act
        $oauthResponseTransfer = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        //Assert
        $this->assertFalse($oauthResponseTransfer->getIsValid());
    }

    public function testProcessAccessTokenRequestShouldReturnNewTokenEveryTimeForSameUser(): void
    {
        // Arrange
        $this->createTestClient();
        $this->setOauthUserProviderPluginMock(true);
        $this->setOauthRequestGrantTypeConfigurationProviderPluginMock(UserPasswordGrantTypeBuilder::class, static::IDENTIFIER_PASSWORD);
        $oauthRequestTransfer = $this->tester->createOauthRequestTransfer(
            static::FAKE_USERNAME_BACKEND_API,
            static::GLUE_BACKEND_API_APPLICATION,
            static::IDENTIFIER_PASSWORD,
        );

        // Act
        $oauthResponseTransfer1 = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);
        $oauthResponseTransfer2 = $this->getOauthFacade()->processAccessTokenRequest($oauthRequestTransfer);

        // Assert
        $this->assertTrue($oauthResponseTransfer1->getIsValid());
        $this->assertTrue($oauthResponseTransfer2->getIsValid());
        $this->assertNotSame($oauthResponseTransfer1->getAccessToken(), $oauthResponseTransfer2->getAccessToken());
    }

    protected function setUserProviderPluginMock(?bool $isSuccess = true): void
    {
        $userProviderPluginMock = $this->getMockBuilder(OauthUserProviderPluginInterface::class)
            ->onlyMethods(['getUser', 'accept'])
            ->getMock();

        $userProviderPluginMock->method('getUser')->willReturnCallback(
            function (OauthUserTransfer $oauthUserTransfer) use ($isSuccess) {
                $oauthUserTransfer->setIsSuccess($isSuccess);

                if ($isSuccess) {
                    $oauthUserTransfer->setUserIdentifier(
                        json_encode(
                            (new CustomerIdentifierTransfer())
                                ->setCustomerReference('DE--test')
                                ->setIdCustomer(999)
                                ->toArray(),
                        ),
                    );
                }

                return $oauthUserTransfer;
            },
        );

        $userProviderPluginMock
            ->method('accept')
            ->willReturn(true);

        $this->tester->setDependency(
            OauthDependencyProvider::PLUGIN_USER_PROVIDER,
            [
                $userProviderPluginMock,
            ],
        );
    }

    protected function setCredentialsCheckingUserProviderPluginMock(string $username, string $password): void
    {
        $userProviderPluginMock = $this->getMockBuilder(OauthUserProviderPluginInterface::class)
            ->onlyMethods(['getUser', 'accept'])
            ->getMock();

        $userProviderPluginMock->method('getUser')->willReturnCallback(
            function (OauthUserTransfer $oauthUserTransfer) use ($username, $password) {
                $isSuccess = $oauthUserTransfer->getUsername() === $username && $oauthUserTransfer->getPassword() === $password;
                $oauthUserTransfer->setIsSuccess($isSuccess);

                if ($isSuccess) {
                    $oauthUserTransfer->setUserIdentifier(json_encode((new CustomerIdentifierTransfer())->setCustomerReference('DE--test')->setIdCustomer(999)->toArray()));
                }

                return $oauthUserTransfer;
            },
        );
        $userProviderPluginMock->method('accept')->willReturn(true);

        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_USER_PROVIDER, [$userProviderPluginMock]);
    }

    protected function setGrantTypeConfigurationProviderPluginMock(): void
    {
        $grantTypeConfigurationProviderPluginMock = $this->getMockBuilder(OauthGrantTypeConfigurationProviderPluginInterface::class)
            ->onlyMethods(['getGrantTypeConfiguration'])
            ->getMock();

        $grantTypeConfigurationProviderPluginMock->method('getGrantTypeConfiguration')->willReturnCallback(
            function () {
                $oauthGrantTypeConfigurationTransfer = (new OauthGrantTypeConfigurationTransfer())
                    ->setIdentifier('password')
                    ->setFullyQualifiedClassName(PasswordGrantType::class);

                return $oauthGrantTypeConfigurationTransfer;
            },
        );

        $this->tester->setDependency(
            OauthDependencyProvider::PLUGINS_GRANT_TYPE_CONFIGURATION_PROVIDER,
            [
                $grantTypeConfigurationProviderPluginMock,
            ],
        );
    }

    protected function createTestClient(): void
    {
        $oauthClientEntity = SpyOauthClientQuery::create()
            ->filterByIdentifier(static::CLIENT_IDENTIFIER)
            ->findOneOrCreate();

        $oauthClientEntity
            ->setName('test api client')
            ->setSecret(password_hash(static::CLIENT_SECRET, PASSWORD_BCRYPT))
            ->setIsConfidential(true)
            ->save();
    }

    /**
     * @deprecated Use {@link \SprykerTest\Zed\Oauth\OauthBusinessTester::createOauthRequestTransfer()} instead.
     *
     * @return \Generated\Shared\Transfer\OauthRequestTransfer
     */
    protected function createOauthRequestTransfer(): OauthRequestTransfer
    {
        $oauthRequestTransfer = new OauthRequestTransfer();
        $oauthRequestTransfer
            ->setGrantType('password')
            ->setClientId(static::CLIENT_IDENTIFIER)
            ->setClientSecret(static::CLIENT_SECRET)
            ->setUsername('spencor.hopkin@spryker.com')
            ->setPassword('change123');

        return $oauthRequestTransfer;
    }

    protected function getOauthConfigMock(): OauthConfig
    {
        $oauthConfigMock = $this->createMock(OauthConfig::class);
        $oauthConfigMock
            ->method('getPrivateKeyPath')->willReturn(Config::getInstance()->get(OauthConstants::PRIVATE_KEY_PATH));
        $oauthConfigMock
            ->method('getPublicKeyPath')->willReturn(Config::getInstance()->get(OauthConstants::PUBLIC_KEY_PATH));
        $oauthConfigMock
            ->method('getAccessTokenTTL')->willReturn('PT8H');
        $oauthConfigMock
            ->method('getRefreshTokenTTL')->willReturn('P1M');

        return $oauthConfigMock;
    }

    protected function setOauthDependencies(): void
    {
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REFRESH_TOKEN_READER, [
            new OauthRefreshTokenReaderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REFRESH_TOKEN_SAVER, [
            new OauthRefreshTokenSaverPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REFRESH_TOKEN_PERSISTENCE, [
            new OauthRefreshTokenPersistencePlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_EXPIRED_REFRESH_TOKEN_REMOVER, [
            new OauthExpiredRefreshTokenRemoverPlugin(),
        ]);
    }

    protected function haveOauthClient(?string $secret, bool $isConfidential): string
    {
        $clientIdentifier = sprintf('oauth-client-%s', uniqid());

        (new SpyOauthClient())
            ->setIdentifier($clientIdentifier)
            ->setName('client name')
            ->setRedirectUri('https://client.example.com/callback')
            ->setSecret($secret)
            ->setIsConfidential($isConfidential)
            ->save();

        return $clientIdentifier;
    }

    protected function getOauthFacade(?OauthConfig $oauthConfigMock = null): AbstractFacade
    {
        if (!$oauthConfigMock) {
            return $this->tester->getFacade();
        }

        $oauthBusinessFactory = new OauthBusinessFactory();
        $oauthBusinessFactory->setConfig($oauthConfigMock);

        return $this->tester->getFacade()
            ->setFactory($oauthBusinessFactory);
    }

    /**
     * @param string $grantTypeBuilderClass
     * @param string $identifier
     *
     * return void
     *
     * @return void
     */
    protected function setOauthRequestGrantTypeConfigurationProviderPluginMock(string $grantTypeBuilderClass, string $identifier): void
    {
        $oauthRequestGrantTypeConfigurationProviderPluginMock = $this->getMockBuilder(OauthRequestGrantTypeConfigurationProviderPluginInterface::class)
            ->onlyMethods(['isApplicable', 'getGrantTypeConfiguration'])
            ->getMock();

        $oauthRequestGrantTypeConfigurationProviderPluginMock
            ->method('isApplicable')
            ->willReturn(true);

        $oauthRequestGrantTypeConfigurationProviderPluginMock
            ->method('getGrantTypeConfiguration')
            ->willReturnCallback(
                function () use ($grantTypeBuilderClass, $identifier) {
                    $oauthGrantTypeConfigurationTransfer = (new OauthGrantTypeConfigurationTransfer())
                        ->setIdentifier($identifier)
                        ->setBuilderFullyQualifiedClassName($grantTypeBuilderClass);

                    return $oauthGrantTypeConfigurationTransfer;
                },
            );

        $this->tester->setDependency(
            OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER,
            [$oauthRequestGrantTypeConfigurationProviderPluginMock],
        );
    }

    protected function setOauthUserProviderPluginMock(?bool $isSuccess = true): void
    {
        $userProviderPluginMock = $this->getMockBuilder(OauthUserProviderPluginInterface::class)
            ->onlyMethods(['getUser', 'accept'])
            ->getMock();

        $userProviderPluginMock->method('getUser')->willReturnCallback(
            function (OauthUserTransfer $oauthUserTransfer) use ($isSuccess) {
                $oauthUserTransfer
                    ->setIsSuccess($isSuccess);

                if ($isSuccess) {
                    $oauthUserTransfer->setUserIdentifier(
                        json_encode(
                            (new UserIdentifierTransfer())
                                    ->toArray(),
                        ),
                    );
                }

                return $oauthUserTransfer;
            },
        );

        $userProviderPluginMock
            ->method('accept')
            ->willReturn(true);

        $this->tester->setDependency(
            OauthDependencyProvider::PLUGINS_OAUTH_USER_PROVIDER,
            [
                $userProviderPluginMock,
            ],
        );
    }
}
