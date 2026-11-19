<?php

namespace App\Enums;

enum LoginFailureReason: string
{
    case InvalidCredentials = 'invalid_credentials';
    case Inactive = 'inactive';
    case NoGroup = 'no_group';
    case InvalidGroup = 'invalid_group';
}
