<?php

namespace App\Enums;

enum ShareType: string
{
    case User = 'user';
    case Team = 'team';
    case PublicLink = 'public_link';
}
