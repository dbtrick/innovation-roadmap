<?php

namespace App\Enums;

enum InnovationType: string
{
    case Application = 'Application';
    case InternalTool = 'Internal Tool';
    case FeatureEnhancement = 'Feature Enhancement';
    case BusinessProcess = 'Business Process';
    case StandardCertification = 'Standard/Certification';
    case OtherDevelopment = 'Other Development';
}
