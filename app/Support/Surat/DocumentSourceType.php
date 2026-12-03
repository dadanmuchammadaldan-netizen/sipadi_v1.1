<?php

namespace App\Support\Surat;

enum DocumentSourceType: string
{
    case EXTERNAL = 'external';
    case INTERNAL = 'internal';
}
