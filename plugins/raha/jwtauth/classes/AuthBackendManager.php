<?php

namespace RAHA\JWTAuth\Classes;

use Backend\Classes\AuthManager;

/**
 * {@inheritDoc}
 */
class AuthBackendManager extends AuthManager
{
    /**
     * {@inheritDoc}
     */
    protected $userModel = \RAHA\JWTAuth\Models\BackendUser::class;
}
