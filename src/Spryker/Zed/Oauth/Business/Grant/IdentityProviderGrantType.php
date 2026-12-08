<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\Oauth\Business\Grant;

use DateInterval;
use Generated\Shared\Transfer\OauthIdentityProviderAuthenticationRequestTransfer;
use Generated\Shared\Transfer\OauthUserTransfer;
use Generated\Shared\Transfer\ResourceOwnerTransfer;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Grant\AbstractGrant;
use League\OAuth2\Server\RequestEvent;
use League\OAuth2\Server\ResponseTypes\ResponseTypeInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeInterface;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\OauthExtension\Dependency\Plugin\OauthIdentityProviderAuthenticatorPluginInterface;

/**
 * Proves the authorization code of an external identity provider with an authenticator plugin, then lets the user providers
 * build the user from the proven resource owner only: the request carries proof, never an identity to trust.
 *
 * Issues no refresh token: a refresh never asks the identity provider, so it would keep a person signed in after the provider disabled them.
 */
class IdentityProviderGrantType extends AbstractGrant implements GrantTypeInterface
{
    protected const string REQUEST_PARAMETER_IDENTITY_PROVIDER = 'identity_provider';

    protected const string REQUEST_PARAMETER_CODE = 'code';

    protected const string REQUEST_PARAMETER_CODE_VERIFIER = 'code_verifier';

    /**
     * Not `redirect_uri`: League's `validateClient()` reads that name as the redirect URI of the Spryker OAuth client.
     */
    protected const string REQUEST_PARAMETER_REDIRECT_URI = 'identity_provider_redirect_uri';

    protected const string REQUEST_PARAMETER_SCOPE = 'scope';

    /**
     * @uses \Spryker\Zed\Oauth\Business\Model\League\Grant\GrantTypeExecutor::createAccessTokenRequest()
     */
    protected const string REQUEST_PARAMETER_REQUEST_APPLICATION = 'request_application';

    protected const array REQUIRED_REQUEST_PARAMETERS = [
        self::REQUEST_PARAMETER_IDENTITY_PROVIDER,
        self::REQUEST_PARAMETER_CODE,
        self::REQUEST_PARAMETER_CODE_VERIFIER,
        self::REQUEST_PARAMETER_REDIRECT_URI,
    ];

    /**
     * @var \Spryker\Zed\Oauth\Business\Model\League\Repositories\UserRepositoryInterface
     */
    protected $userRepository;

    /**
     * @var \Spryker\Zed\Oauth\Business\Model\League\Repositories\ScopeRepositoryInterface
     */
    protected $scopeRepository;

    /**
     * @param list<\Spryker\Zed\OauthExtension\Dependency\Plugin\OauthIdentityProviderAuthenticatorPluginInterface> $oauthIdentityProviderAuthenticatorPlugins
     */
    public function __construct(protected array $oauthIdentityProviderAuthenticatorPlugins)
    {
    }

    public function respondToAccessTokenRequest(
        ServerRequestInterface $request,
        ResponseTypeInterface $responseType,
        DateInterval $accessTokenTTL
    ): ResponseTypeInterface {
        $requestApplication = $this->getRequestParameter(static::REQUEST_PARAMETER_REQUEST_APPLICATION, $request);
        $client = $this->validateClient($request);
        $scopes = $this->validateScopes($this->getRequestParameter(static::REQUEST_PARAMETER_SCOPE, $request, $this->defaultScope));
        $user = $this->validateUser($request, $client, $requestApplication);

        $finalizedScopes = $this->scopeRepository->finalizeScopes($scopes, $this->getIdentifier(), $client, $user->getIdentifier(), $requestApplication);

        $accessToken = $this->issueAccessToken($accessTokenTTL, $client, $user->getIdentifier(), $finalizedScopes);

        $this->getEmitter()->emit(new RequestEvent(RequestEvent::ACCESS_TOKEN_ISSUED, $request));
        $responseType->setAccessToken($accessToken);

        return $responseType;
    }

    public function getIdentifier(): string
    {
        return OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER;
    }

    protected function validateUser(
        ServerRequestInterface $request,
        ClientEntityInterface $clientEntity,
        ?string $requestApplication
    ): UserEntityInterface {
        foreach (static::REQUIRED_REQUEST_PARAMETERS as $requestParameter) {
            if (!$this->getRequestParameter($requestParameter, $request)) {
                throw OAuthServerException::invalidRequest($requestParameter);
            }
        }

        $provenResourceOwnerTransfer = $this->findProvenResourceOwner(
            (new OauthIdentityProviderAuthenticationRequestTransfer())
                ->setIdentityProvider($this->getRequestParameter(static::REQUEST_PARAMETER_IDENTITY_PROVIDER, $request))
                ->setCode($this->getRequestParameter(static::REQUEST_PARAMETER_CODE, $request))
                ->setCodeVerifier($this->getRequestParameter(static::REQUEST_PARAMETER_CODE_VERIFIER, $request))
                ->setRedirectUri($this->getRequestParameter(static::REQUEST_PARAMETER_REDIRECT_URI, $request))
                ->setRequestApplication($requestApplication),
        );

        if ($provenResourceOwnerTransfer === null) {
            throw $this->createInvalidCredentialsException($request);
        }

        $userEntity = $this->userRepository->getUserEntityByRequest(
            [OauthUserTransfer::RESOURCE_OWNER => $provenResourceOwnerTransfer],
            $this->getIdentifier(),
            $clientEntity,
        );

        if ($userEntity === null) {
            throw $this->createInvalidCredentialsException($request);
        }

        return $userEntity;
    }

    protected function findProvenResourceOwner(
        OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
    ): ?ResourceOwnerTransfer {
        $oauthIdentityProviderAuthenticatorPlugin = $this->findOauthIdentityProviderAuthenticatorPlugin($oauthIdentityProviderAuthenticationRequestTransfer);

        if ($oauthIdentityProviderAuthenticatorPlugin === null) {
            return null;
        }

        $oauthIdentityProviderAuthenticationResponseTransfer = $oauthIdentityProviderAuthenticatorPlugin->authenticate($oauthIdentityProviderAuthenticationRequestTransfer);

        if (!$oauthIdentityProviderAuthenticationResponseTransfer->getIsSuccessful()) {
            return null;
        }

        return $oauthIdentityProviderAuthenticationResponseTransfer->getResourceOwner();
    }

    protected function findOauthIdentityProviderAuthenticatorPlugin(
        OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
    ): ?OauthIdentityProviderAuthenticatorPluginInterface {
        foreach ($this->oauthIdentityProviderAuthenticatorPlugins as $oauthIdentityProviderAuthenticatorPlugin) {
            if ($oauthIdentityProviderAuthenticatorPlugin->isApplicable($oauthIdentityProviderAuthenticationRequestTransfer)) {
                return $oauthIdentityProviderAuthenticatorPlugin;
            }
        }

        return null;
    }

    protected function createInvalidCredentialsException(ServerRequestInterface $request): OAuthServerException
    {
        $this->getEmitter()->emit(new RequestEvent(RequestEvent::USER_AUTHENTICATION_FAILED, $request));

        return OAuthServerException::invalidCredentials();
    }
}
