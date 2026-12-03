<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Oauth\Business\Model\League\Grant;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\OauthGrantTypeConfigurationTransfer;
use League\OAuth2\Server\Grant\GrantTypeInterface as LeagueGrantTypeInterface;
use Spryker\Zed\Oauth\Business\Exception\InvalidBuilderException;
use Spryker\Zed\Oauth\Business\Exception\InvalidGrantException;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeBuilder;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface;
use Spryker\Zed\Oauth\Business\Model\League\RepositoryBuilderInterface;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthGrantTypeBuilderPluginInterface;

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
 * @group GrantTypeBuilderTest
 * Add your own group annotations below this line
 */
class GrantTypeBuilderTest extends Unit
{
    protected const string GRANT_TYPE_IDENTIFIER = 'grant-type-identifier';

    protected const string REFRESH_TOKEN_TIME_TO_LIVE = 'P1M';

    public function testGivenTheConfigurationNamesARegisteredBuilderPluginWhenTheGrantIsBuiltThenThePluginBuildsIt(): void
    {
        // Arrange
        $grant = $this->createMock(GrantTypeInterface::class);
        $oauthGrantTypeBuilderPlugin = $this->createOauthGrantTypeBuilderPlugin($grant);
        $grantTypeBuilder = $this->createGrantTypeBuilder([$oauthGrantTypeBuilderPlugin]);

        // Act
        $builtGrant = $grantTypeBuilder->buildGrant($this->createOauthGrantTypeConfigurationTransfer($oauthGrantTypeBuilderPlugin::class));

        // Assert
        $this->assertSame($grant, $builtGrant);
    }

    public function testGivenARegisteredBuilderPluginThatBuildsAGrantWithoutTheOauthGrantTypeInterfaceWhenTheGrantIsBuiltThenAnInvalidGrantExceptionIsThrown(): void
    {
        // Arrange
        $oauthGrantTypeBuilderPlugin = $this->createOauthGrantTypeBuilderPlugin($this->createMock(LeagueGrantTypeInterface::class));
        $grantTypeBuilder = $this->createGrantTypeBuilder([$oauthGrantTypeBuilderPlugin]);

        // Assert
        $this->expectException(InvalidGrantException::class);

        // Act
        $grantTypeBuilder->buildGrant($this->createOauthGrantTypeConfigurationTransfer($oauthGrantTypeBuilderPlugin::class));
    }

    public function testGivenTheConfigurationNamesABuilderPluginThatIsNotRegisteredWhenTheGrantIsBuiltThenAnInvalidBuilderExceptionIsThrown(): void
    {
        // Arrange
        $oauthGrantTypeBuilderPlugin = $this->createOauthGrantTypeBuilderPlugin($this->createMock(GrantTypeInterface::class));
        $grantTypeBuilder = $this->createGrantTypeBuilder([]);

        // Assert
        $this->expectException(InvalidBuilderException::class);

        // Act
        $grantTypeBuilder->buildGrant($this->createOauthGrantTypeConfigurationTransfer($oauthGrantTypeBuilderPlugin::class));
    }

    /**
     * @param list<\Spryker\Zed\OauthExtension\Dependency\Plugin\OauthGrantTypeBuilderPluginInterface> $oauthGrantTypeBuilderPlugins
     *
     * @return \Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeBuilder
     */
    protected function createGrantTypeBuilder(array $oauthGrantTypeBuilderPlugins): GrantTypeBuilder
    {
        $oauthConfigMock = $this->createMock(OauthConfig::class);
        $oauthConfigMock->method('getRefreshTokenTTL')->willReturn(static::REFRESH_TOKEN_TIME_TO_LIVE);

        return new GrantTypeBuilder(
            $this->createMock(RepositoryBuilderInterface::class),
            $oauthConfigMock,
            $oauthGrantTypeBuilderPlugins,
        );
    }

    protected function createOauthGrantTypeBuilderPlugin(LeagueGrantTypeInterface $grant): OauthGrantTypeBuilderPluginInterface
    {
        $oauthGrantTypeBuilderPluginMock = $this->createMock(OauthGrantTypeBuilderPluginInterface::class);
        $oauthGrantTypeBuilderPluginMock->method('buildGrant')->willReturn($grant);

        return $oauthGrantTypeBuilderPluginMock;
    }

    protected function createOauthGrantTypeConfigurationTransfer(string $builderFullyQualifiedClassName): OauthGrantTypeConfigurationTransfer
    {
        return (new OauthGrantTypeConfigurationTransfer())
            ->setIdentifier(static::GRANT_TYPE_IDENTIFIER)
            ->setBuilderFullyQualifiedClassName($builderFullyQualifiedClassName);
    }
}
