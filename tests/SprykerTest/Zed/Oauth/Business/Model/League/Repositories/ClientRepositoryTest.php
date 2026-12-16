<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oauth\Business\Model\League\Repositories;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\SpyOauthClientEntityTransfer;
use Spryker\Zed\Oauth\Business\Model\League\Repositories\ClientRepository;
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
 * @group ClientRepositoryTest
 * Add your own group annotations below this line
 */
class ClientRepositoryTest extends Unit
{
    protected const string CLIENT_IDENTIFIER_FOUND = 'client-repository-test-found';

    protected const string CLIENT_IDENTIFIER_WITHOUT_IDENTIFIER = 'client-repository-test-without-identifier';

    protected const string CLIENT_IDENTIFIER_WITH_EMPTY_IDENTIFIER = 'client-repository-test-with-empty-identifier';

    protected const string CLIENT_NAME = 'Customer client';

    public function testGetClientEntityReturnsClientEntityWhenClientIsFound(): void
    {
        // Arrange
        $clientRepository = new ClientRepository($this->createOauthRepositoryMock(
            (new SpyOauthClientEntityTransfer())
                ->setIdentifier(static::CLIENT_IDENTIFIER_FOUND)
                ->setName(static::CLIENT_NAME),
        ));

        // Act
        $clientEntity = $clientRepository->getClientEntity(static::CLIENT_IDENTIFIER_FOUND);

        // Assert
        $this->assertNotNull($clientEntity);
        $this->assertSame(static::CLIENT_IDENTIFIER_FOUND, $clientEntity->getIdentifier());
        $this->assertSame(static::CLIENT_NAME, $clientEntity->getName());
        $this->assertSame('', $clientEntity->getRedirectUri());
    }

    /**
     * @dataProvider storedClientWithoutUsableIdentifierDataProvider
     */
    public function testGetClientEntityReturnsNullWhenStoredClientHasNoUsableIdentifier(string $clientIdentifier, ?string $storedIdentifier): void
    {
        // Arrange
        $clientRepository = new ClientRepository($this->createOauthRepositoryMock(
            (new SpyOauthClientEntityTransfer())->setIdentifier($storedIdentifier)->setName(static::CLIENT_NAME),
        ));

        // Act
        $clientEntity = $clientRepository->getClientEntity($clientIdentifier);

        // Assert
        $this->assertNull($clientEntity);
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function storedClientWithoutUsableIdentifierDataProvider(): array
    {
        return [
            'missing identifier' => [static::CLIENT_IDENTIFIER_WITHOUT_IDENTIFIER, null],
            'empty identifier' => [static::CLIENT_IDENTIFIER_WITH_EMPTY_IDENTIFIER, ''],
        ];
    }

    protected function createOauthRepositoryMock(SpyOauthClientEntityTransfer $spyOauthClientEntityTransfer): OauthRepositoryInterface
    {
        $oauthRepositoryMock = $this->createMock(OauthRepositoryInterface::class);
        $oauthRepositoryMock->method('findClientByIdentifier')->willReturn($spyOauthClientEntityTransfer);

        return $oauthRepositoryMock;
    }
}
