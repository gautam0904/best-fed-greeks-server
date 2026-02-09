<?php

namespace RAHA\JWTAuth\Classes;

use RainLab\User\Classes\AuthManager as RainAuthManager;

/**
 * {@inheritDoc}
 */
class AuthManager extends RainAuthManager
{
    /**
     * {@inheritDoc}
     */
    protected $userModel = \RAHA\JWTAuth\Models\User::class;
}
