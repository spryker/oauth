<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oauth\Business\Model\League\Grant;

use Codeception\Test\Unit;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use Spryker\Zed\Oauth\Business\Model\League\Grant\RefreshTokenGrantType;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Oauth
 * @group Business
 * @group Model
 * @group League
 * @group Grant
 * @group RefreshTokenGrantTypeTest
 * Add your own group annotations below this line
 */
class RefreshTokenGrantTypeTest extends Unit
{
    protected const string SCOPE_FIRST = 'test:scope:first';

    protected const string SCOPE_SECOND = 'test:scope:second';

    /**
     * @dataProvider scopesDataProvider
     *
     * @param array<string>|string $scopes
     * @param array<string> $expectedScopeIdentifiers
     */
    public function testValidateScopesSkipsEmptyScopeIdentifiers(array|string $scopes, array $expectedScopeIdentifiers): void
    {
        // Arrange
        $refreshTokenGrantType = $this->createRefreshTokenGrantType();

        // Act
        $scopeEntities = $refreshTokenGrantType->validateScopes($scopes);

        // Assert
        $this->assertSame($expectedScopeIdentifiers, $this->getScopeIdentifiers($scopeEntities));
    }

    /**
     * @return array<string, array{array<string>|string, array<string>}>
     */
    public static function scopesDataProvider(): array
    {
        return [
            'empty scope string' => ['', []],
            'scope list with empty identifiers' => [['', static::SCOPE_FIRST, '', static::SCOPE_SECOND], [static::SCOPE_FIRST, static::SCOPE_SECOND]],
        ];
    }

    public function testValidateScopesWithNullScopesReturnsNoScopes(): void
    {
        // Arrange
        $refreshTokenGrantType = $this->createRefreshTokenGrantType();

        // Act
        $scopeEntities = $refreshTokenGrantType->validateScopes(null);

        // Assert
        $this->assertSame([], $scopeEntities);
    }

    protected function createRefreshTokenGrantType(): RefreshTokenGrantType
    {
        return new RefreshTokenGrantType();
    }

    /**
     * @param array<\League\OAuth2\Server\Entities\ScopeEntityInterface> $scopeEntities
     *
     * @return array<string>
     */
    protected function getScopeIdentifiers(array $scopeEntities): array
    {
        return array_map(static fn (ScopeEntityInterface $scopeEntity): string => $scopeEntity->getIdentifier(), $scopeEntities);
    }
}
