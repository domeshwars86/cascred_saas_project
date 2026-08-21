<?php

namespace App\Enums;

enum BranchStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
