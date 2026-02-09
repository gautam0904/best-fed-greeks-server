<?php

namespace RAHA\JWTAuth\Models;

use Tymon\JWTAuth\Contracts\JWTSubject;
use RAHA\BestFedGreeksUsers\Models\BackendUser as BaseUser;

class BackendUser extends BaseUser implements JWTSubject
{
    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        $claims = [
            'backend'=>true
        ];

        if($this->role->code) {
            $claims['role'] = $this->role->code;
        }

        if($this->role->permissions) {
            $claims['permissions'] = $this->role->permissions;
        }

        return $claims;
    }
}