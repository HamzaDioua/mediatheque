<?php

namespace App\Enum;

enum ContributionRole: string
{
    case AUTHOR = 'AUTHOR';
    case TRANSLATOR = 'TRANSLATOR';
    case ILLUSTRATOR = 'ILLUSTRATOR';
    case DIRECTOR = 'DIRECTOR';
    case ACTOR = 'ACTOR';
}
