<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oauth\Business\Model\League\Grant;

use Codeception\Test\Unit;
use Spryker\Zed\Oauth\Business\Model\League\Grant\PasswordGrantType;
use Spryker\Zed\Oauth\Business\Model\League\Repositories\ScopeRepositoryInterface;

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
 * @group PasswordGrantTypeTest
 * Add your own group annotations below this line
 */
class PasswordGrantTypeTest extends Unit
{
    /**
     * @dataProvider emptyScopesDataProvider
     */
    public function testValidateScopesWithoutScopesReturnsNoScopes(?string $scopes): void
    {
        // Arrange
        $passwordGrantType = $this->createPasswordGrantType();

        // Act
        $scopeEntities = $passwordGrantType->validateScopes($scopes);

        // Assert
        $this->assertSame([], $scopeEntities);
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function emptyScopesDataProvider(): array
    {
        return [
            'missing scope parameter' => [null],
            'empty scope parameter' => [''],
        ];
    }

    protected function createPasswordGrantType(): PasswordGrantType
    {
        $scopeRepositoryMock = $this->createMock(ScopeRepositoryInterface::class);
        $scopeRepositoryMock->expects($this->never())->method('getScopeEntityByIdentifier');

        $passwordGrantType = new PasswordGrantType();
        $passwordGrantType->setScopeRepository($scopeRepositoryMock);

        return $passwordGrantType;
    }
}
