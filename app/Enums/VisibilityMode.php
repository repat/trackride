<?php

namespace App\Enums;

enum VisibilityMode: string
{
    case Private = 'private';
    case Queue = 'queue';
    case Eta = 'eta';
    case Live = 'live';
}
