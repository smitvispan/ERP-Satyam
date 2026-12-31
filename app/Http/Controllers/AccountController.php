<?php

namespace App\Http\Controllers;

use App\Models\Account;

class AccountController extends RegisterController
{
    protected const ENTRY = Account::class;

    protected const VIEW = 'modules.Account';
}
