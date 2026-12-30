<?php

namespace App\Enums;

enum AbuseCategory: string
{
    case Copyright = 'copyright';
    case Pornography = 'pornography';
    case Violence = 'violence';
    case Crime = 'crime';
    case Malware = 'malware';
    case Other = 'other';
}
