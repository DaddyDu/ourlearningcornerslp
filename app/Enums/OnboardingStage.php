<?php

namespace App\Enums;

enum OnboardingStage: int
{
    case RegisteredPendingForm = 1;
    case UnderReview = 2;
    case GroupAssigned = 3;
}
