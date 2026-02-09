<?php

namespace RAHA\JWTAuth\Http\Controllers;

use Event;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use RAHA\JWTAuth\Classes\JWTAuth;
use RAHA\JWTAuth\Classes\JWTBackendAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use RAHA\JWTAuth\Http\Requests\LoginRequest;

class LoginController extends Controller
{
    /**
     * Login the user
     *
     * @param JWTAuth      $auth
     * @param LoginRequest $request
     *
     * @return Illuminate\Http\Response
     */
    public function __invoke(
        JWTAuth $auth
    ) {
        $request = request();
        $app = app();
        $login = $request->get('login');

        if(strpos($login, '@') === false) return $this->doBackendLogin(resolve('RAHA\JWTAuth\Classes\JWTBackendAuth'));
        
        $credentials = [
            'email' => $request->get('login'),
            'password' => $request->get('password')
        ];

        Event::fire('rainlab.user.beforeAuthenticate', [$this, $credentials]);

        try {
            if (!$token = $auth->attempt($credentials)) {
                return response()->json(
                    ['error' => 'invalid_credentials'],
                    Response::HTTP_UNAUTHORIZED
                );
            }
        } catch (JWTException $e) {
            return response()->json(
                ['error' => 'could_not_create_token'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $user = $auth->setToken($token)->authenticate();

        if ($user->isBanned()) {
            $auth->invalidate();
            return response()->json(
                ['error' => 'user_is_banned'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        if (!$user->is_activated) {
            $auth->invalidate();
            return response()->json(
                ['error' => 'user_inactive'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        return response()->json(compact('token', 'user'));
    }

    protected function doBackendLogin(JWTBackendAuth $auth) {
        $raw_request = request();
        $login = $raw_request->get('login');
        $password = $raw_request->get('password');

        $credentials = [
            'login'=>$login,
            'password'=>$password
        ];

        try {
            if (!$token = $auth->attempt($credentials)) {
                return response()->json(
                    ['error' => 'invalid_credentials'],
                    Response::HTTP_UNAUTHORIZED
                );
            }
        } catch (JWTException $e) {
            return response()->json(
                ['error' => 'could_not_create_token'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $user = $auth->setToken($token)->authenticate();

        if ($user->deleted_at) {
            $auth->invalidate();
            return response()->json(
                ['error' => 'user_inactive'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $user->role = $user->role;

        return response()->json(compact('token', 'user'));
    }
}