<?php

namespace RAHA\JWTAuth\Classes;

use Tymon\JWTAuth\JWTAuth as BaseJWTAuth;
use Tymon\JWTAuth\Http\Parser\Parser;

class JWTBackendAuth extends BaseJWTAuth
{
    public function __construct(
        \Tymon\JWTAuth\Manager $manager,
        \RAHA\JWTAuth\Classes\AuthBackendAdapter $auth,
        Parser $parser
    ) {
        parent::__construct($manager, $auth, $parser);
    }

    /**
     * Register user
     *
     * @param array $data
     * @param boolean $activate
     * @return October\Rain\Database\Model
     */
    public function register(array $data, $activate = false)
    {
        return $this->auth->register($data, $activate);
    }

    /**
     * Find the user by ID
     *
     * @param int $userId
     * @return October\Rain\Database\Model
     */
    public function findUserById($userId)
    {
        return $this->auth->byId($userId);
    }
}