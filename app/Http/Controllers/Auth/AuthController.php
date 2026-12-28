<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\ThrottlesForms;
use Illuminate\Routing\Controller;
use Wirechat\Wirechat\Facades\Wirechat;

abstract class AuthController extends Controller
{
    use ThrottlesForms;

    /** Where a signed-in user lands: the chat list. */
    protected function chats(): string
    {
        return Wirechat::getDefaultPanel()->chatsRoute(false);
    }
}
