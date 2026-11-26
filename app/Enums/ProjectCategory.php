<?php

namespace App\Enums;

/** Project categories listed in the SIC capstone guidelines. */
enum ProjectCategory: string
{
    case InformationSystems = 'information_systems';
    case WebApplications = 'web';
    case MobileComputing = 'mobile';
    case Multimedia = 'multimedia';
    case Network = 'network';
    case ItManagement = 'it_management';

    public function label(): string
    {
        return match ($this) {
            self::InformationSystems => 'Information systems for an actual client (with pilot testing)',
            self::WebApplications => 'Web applications (at least alpha tested on a live server)',
            self::MobileComputing => 'Mobile computing systems',
            self::Multimedia => 'Multimedia: games, e-learning, interactive systems and kiosks',
            self::Network => 'Network design, implementation and management',
            self::ItManagement => 'IT management: strategic plan, security analysis and implementation',
        };
    }
}
