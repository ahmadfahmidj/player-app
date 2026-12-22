<?php

namespace App\Support;

enum EventScheduleStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
