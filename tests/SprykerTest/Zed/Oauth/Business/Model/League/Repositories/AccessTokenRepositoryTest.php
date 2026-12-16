<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oauth\Business\Model\League\Repositories;

use Codeception\Test\Unit;
use Spryker\Zed\Oauth\Business\Model\League\Entities\ClientEntity;
use Spryker\Zed\Oauth\Business\Model\League\Repositories\AccessTokenRepository;
use Spryker\Zed\Oauth\Dependency\Service\OauthToUtilEncodingServiceInterface;
use Spryker\Zed\Oauth\Persistence\OauthEntityManagerInterface;
use Spryker\Zed\Oauth\Persistence\OauthRepositoryInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oauth
 * @group Business
 * @group Model
 * @group League
 * @group Repositories
 * @group AccessTokenRepositoryTest
 * Add your own group annotations below this line
 */
class AccessTokenRepositoryTest extends Unit
{
    protected const string CLIENT_IDENTIFIER = 'frontend';

    protected const string USER_IDENTIFIER = '{"id_customer":1}';

    public function testGetNewTokenSetsUserIdentifier(): void
    {
        // Arrange
        $accessTokenRepository = $this->createAccessTokenRepository();

        // Act
        $accessTokenEntity = $accessTokenRepository->getNewToken($this->createClientEntity(), [], static::USER_IDENTIFIER);

        // Assert
        $this->assertSame(static::USER_IDENTIFIER, $accessTokenEntity->getUserIdentifier());
    }

    /**
     * @dataProvider emptyUserIdentifierDataProvider
     */
    public function testGetNewTokenWithoutUsableUserIdentifierLeavesUserIdentifierEmpty(?string $userIdentifier): void
    {
        // Arrange
        $accessTokenRepository = $this->createAccessTokenRepository();

        // Act
        $accessTokenEntity = $accessTokenRepository->getNewToken($this->createClientEntity(), [], $userIdentifier);

        // Assert
        $this->assertNull($accessTokenEntity->getUserIdentifier());
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function emptyUserIdentifierDataProvider(): array
    {
        return [
            'missing user identifier' => [null],
            'empty user identifier' => [''],
        ];
    }

    protected function createAccessTokenRepository(): AccessTokenRepository
    {
        return new AccessTokenRepository(
            $this->createMock(OauthRepositoryInterface::class),
            $this->createMock(OauthEntityManagerInterface::class),
            $this->createMock(OauthToUtilEncodingServiceInterface::class),
        );
    }

    protected function createClientEntity(): ClientEntity
    {
        $clientEntity = new ClientEntity();
        $clientEntity->setIdentifier(static::CLIENT_IDENTIFIER);

        return $clientEntity;
    }
}
