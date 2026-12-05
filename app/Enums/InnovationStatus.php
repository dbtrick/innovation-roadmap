<?php

namespace App\Enums;

enum InnovationStatus: string
{
    case Planned = 'Planned';
    case InProgress = 'In Progress';
    case OnHold = 'On Hold';
    case Completed = 'Completed';
}
