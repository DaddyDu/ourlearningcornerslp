<?php

namespace App\Enums;

enum LearningMaterialType: string
{
    case Handout = 'handout';
    case ResourceLink = 'resource_link';
    case Recording = 'recording';
}
