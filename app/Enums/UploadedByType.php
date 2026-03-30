<?php

namespace App\Enums;

enum UploadedByType: string
{
    case Candidate = 'candidate';
    case Admin = 'admin';
}
