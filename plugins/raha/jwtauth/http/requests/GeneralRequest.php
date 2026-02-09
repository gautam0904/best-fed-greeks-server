<?php

namespace RAHA\JWTAuth\Http\Requests;

use RAHA\JWTAuth\Http\Requests\Request;
use RAHA\JWTAuth\Http\Requests\Traits\CheckLoginAttribute;

// Meant for general requests placeholder
class GeneralRequest extends Request
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [];
    }
}
