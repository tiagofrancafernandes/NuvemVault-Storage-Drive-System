<?php

namespace App\Enums;

enum DriveItemType: string
{
    case Folder = 'folder';
    case File = 'file';
    case Symlink = 'symlink';
}
