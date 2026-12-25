<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\ThrottlesForms;
use Illuminate\Routing\Controller;

abstract class AuthController extends Controller
{
    use ThrottlesForms;
}
