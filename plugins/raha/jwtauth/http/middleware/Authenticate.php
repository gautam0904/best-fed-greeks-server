<?php

/*
 * This file is part of jwt-auth.
 *
 * (c) Sean Tymon <tymon148@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace RAHA\JWTAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Response;
use Tymon\JWTAuth\Http\Middleware\Authenticate as BaseMiddleware;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class Authenticate extends BaseMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     *
     * @throws \Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException
     *
     * @return mixed
     */
    public function handle($request, Closure $next, $user_type='')
    {
        $this->checkForToken($request);

        try {
            if (! $this->auth->parseToken()) {
                throw new UnauthorizedHttpException('jwt-auth', 'Token not found');
            }
        } catch (JWTException $e) {
            throw new UnauthorizedHttpException('jwt-auth', $e->getMessage(), $e, $e->getCode());
        }

        $is_backend = false;
        try {
            $is_backend = $this->auth->getClaim('backend');
        }
        catch(\Exception $e) {
            throw new UnauthorizedHttpException('jwt-auth', $e->getMessage(), $e, $e->getCode());
        }

        if($is_backend && $user_type && $user_type != 'backend') {
            return response()->json(
                ['error' => 'do_not_have_access'],
                Response::HTTP_UNAUTHORIZED
            );
        }
        elseif(!$is_backend && $user_type && $user_type != 'user') {
            return response()->json(
                ['error' => 'do_not_have_access'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        if($is_backend) {
            $backend_auth = resolve('RAHA\JWTAuth\Classes\JWTBackendAuth');
            $backend_auth->setToken($this->auth->getToken()); // Transfer token over so we don't have to get from request again.

            try {
                if (!$user = $backend_auth->authenticate()) {
                    throw new UnauthorizedHttpException('jwt-auth', 'User not found');
                }

                if($user->deleted_at) {
                    throw new UnauthorizedHttpException('jwt-auth', 'Backend user account has been de/activated');
                }
            } catch (JWTException $e) {
                throw new UnauthorizedHttpException('jwt-auth', $e->getMessage(), $e, $e->getCode());
            }
        }
        else {
            try {
                if (!$user = $this->auth->authenticate()) {
                    throw new UnauthorizedHttpException('jwt-auth', 'User not found');
                }

                if($user->deleted_at) {
                    throw new UnauthorizedHttpException('jwt-auth', 'User account has been de/activated');
                }
            } catch (JWTException $e) {
                throw new UnauthorizedHttpException('jwt-auth', $e->getMessage(), $e, $e->getCode());
            }
        }

        return $next($request);
    }
}
