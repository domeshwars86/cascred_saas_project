<?php

namespace App\Enums;

enum EmployeeStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Terminated = 'terminated';
}
