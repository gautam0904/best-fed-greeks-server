<?php

namespace RAHA\BestFedGreeksUsers\Models;

use Tymon\JWTAuth\Contracts\JWTSubject;
use Backend\Models\User as BaseUser;

class BackendUser extends BaseUser
{
    public $morphMany = [
        'messageable' => ['RAHA\BestFedGreeksUsers\Models\HouseChatMessages', 'name' => 'messageable'],
        'interactions' => ['RAHA\BestFedGreeksUsers\Models\HouseChatMessageInteraction', 'name' => 'interactor']
    ];
}