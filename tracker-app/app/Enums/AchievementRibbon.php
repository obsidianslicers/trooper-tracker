<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\Organization;

/**
 * The award names each club gives its troop milestones, and the ribbon colours that go with
 * them (service-records/components/Ribbon.svelte). The milestones are the same for every club.
 *
 * A club's value is the key of the synchronizer it uses, where it has one. Supporter and Donor
 * are no club's: they are the ribbons for months of support and amount donated.
 */
enum AchievementRibbon: string
{
    case LEGION_501ST = '501st';
    case REBEL_LEGION = 'rebel-legion';
    case MANDALORIAN_MERCS = 'mandalorian-mercs';
    case DARK_EMPIRE = 'dark-empire';
    case DROID_BUILDERS = 'droid-builders';
    case SABER_GUILD = 'saber-guild';
    case GALACTIC_ACADEMY = 'galactic-academy';
    case ALL_CLUBS = 'all-clubs';
    case SUPPORTER = 'supporter';
    case DONOR = 'donor';

    /**
     * The ribbons of a top-level club. No club means the overall milestones, and a club without
     * its own set shares theirs.
     */
    public static function forOrganization(?Organization $organization): self
    {
        if ($organization === null)
        {
            return self::ALL_CLUBS;
        }

        $ribbon = self::tryFrom((string) $organization->synchronizer);

        return ($ribbon?->isClub() ? $ribbon : null)
            ?? self::fromClubName($organization->name)
            ?? self::ALL_CLUBS;
    }

    /**
     * Whether this is a club's set, rather than a support ribbon.
     */
    public function isClub(): bool
    {
        return $this !== self::SUPPORTER && $this !== self::DONOR;
    }

    /**
     * The heading of a support ribbon's rack on the service record, or null for a club's.
     */
    public function rackName(): ?string
    {
        return match ($this)
        {
            self::SUPPORTER => __('achievements.Monthly support'),
            self::DONOR => __('achievements.Donations'),
            default => null,
        };
    }

    /**
     * What this club calls a troop milestone, or null for any other achievement.
     */
    public function title(AchievementType $type): ?string
    {
        return match ($this)
        {
            self::LEGION_501ST => self::legion501stTitle($type),
            self::REBEL_LEGION => self::rebelLegionTitle($type),
            self::MANDALORIAN_MERCS => self::mandalorianMercsTitle($type),
            self::DARK_EMPIRE => self::darkEmpireTitle($type),
            self::DROID_BUILDERS => self::droidBuildersTitle($type),
            self::SABER_GUILD => self::saberGuildTitle($type),
            self::GALACTIC_ACADEMY => self::galacticAcademyTitle($type),
            self::ALL_CLUBS => self::allClubsTitle($type),
            self::SUPPORTER, self::DONOR => null,
        };
    }

    /**
     * Clubs are matched by name when they have no synchronizer, or one a plugin adds.
     */
    private static function fromClubName(string $name): ?self
    {
        return match ($name)
        {
            '501st Legion' => self::LEGION_501ST,
            'Rebel Legion' => self::REBEL_LEGION,
            'Mandalorian Mercs' => self::MANDALORIAN_MERCS,
            'Dark Empire' => self::DARK_EMPIRE,
            'Droid Builders' => self::DROID_BUILDERS,
            'Saber Guild' => self::SABER_GUILD,
            'Galactic Academy' => self::GALACTIC_ACADEMY,
            default => null,
        };
    }

    private static function legion501stTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.Combat Readiness Citation'),
            AchievementType::TROOPED_10 => __('achievements.Frontier Service Ribbon'),
            AchievementType::TROOPED_25 => __('achievements.Garrison Duty Excellence Medal'),
            AchievementType::TROOPED_50 => __('achievements.Imperial Medal of Valor'),
            AchievementType::TROOPED_75 => __('achievements.Distinguished Service Cross'),
            AchievementType::TROOPED_100 => __('achievements.Centurion Legionary Bar'),
            AchievementType::TROOPED_150 => __('achievements.Campaign Heroism Star'),
            AchievementType::TROOPED_200 => __('achievements.Order of the Imperial Wing'),
            AchievementType::TROOPED_250 => __('achievements.High Command Merit Badge'),
            AchievementType::TROOPED_300 => __('achievements.Grand Admiral\'s Citation'),
            AchievementType::TROOPED_400 => __('achievements.Medal of the Emperor\'s Will'),
            AchievementType::TROOPED_500 => __('achievements.Honor of the Galactic Empire'),
            AchievementType::TROOPED_501 => __('achievements.Vader\'s Fist - Legion of Honor'),
            default => null,
        };
    }

    private static function rebelLegionTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.Vanguard Initiation Ribbon'),
            AchievementType::TROOPED_10 => __('achievements.Outer Rim Relief Medal'),
            AchievementType::TROOPED_25 => __('achievements.Alliance Commitment Medal'),
            AchievementType::TROOPED_50 => __('achievements.Freedom Guardian Medal'),
            AchievementType::TROOPED_75 => __('achievements.Hopebringer Service Cross'),
            AchievementType::TROOPED_100 => __('achievements.Alliance Heroism Bar'),
            AchievementType::TROOPED_150 => __('achievements.Rogue Squadron Star'),
            AchievementType::TROOPED_200 => __('achievements.Order of the Twin Suns'),
            AchievementType::TROOPED_250 => __('achievements.Yavin Command Merit Badge'),
            AchievementType::TROOPED_300 => __('achievements.General\'s Valor Citation'),
            AchievementType::TROOPED_400 => __('achievements.Medal of Rebel Resolve'),
            AchievementType::TROOPED_500 => __('achievements.Honor of the Rebellion'),
            AchievementType::TROOPED_501 => __('achievements.Leia\'s Vanguard - Legion of Honor'),
            default => null,
        };
    }

    private static function mandalorianMercsTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.Verd\'goten Trial Mark'),
            AchievementType::TROOPED_10 => __('achievements.Clan Patrol Honor'),
            AchievementType::TROOPED_25 => __('achievements.Resol\'nare Duty Crest'),
            AchievementType::TROOPED_50 => __('achievements.Iron Warrior Citation'),
            AchievementType::TROOPED_75 => __('achievements.Veteran Hunter\'s Mark'),
            AchievementType::TROOPED_100 => __('achievements.Beskar Century Crest'),
            AchievementType::TROOPED_150 => __('achievements.Champion of the Resol\'nare'),
            AchievementType::TROOPED_200 => __('achievements.Mand\'alor\'s Wing of Honor'),
            AchievementType::TROOPED_250 => __('achievements.Clan Council Honor Badge'),
            AchievementType::TROOPED_300 => __('achievements.Alor\'ad Elite Citation'),
            AchievementType::TROOPED_400 => __('achievements.Mythosaur Honor Medal'),
            AchievementType::TROOPED_500 => __('achievements.Mandalorian Honor of Legends'),
            AchievementType::TROOPED_501 => __('achievements.Mand\'alor\'s Fist - Clan Honor'),
            default => null,
        };
    }

    private static function darkEmpireTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.Shadow Initiation Mark'),
            AchievementType::TROOPED_10 => __('achievements.Acolyte\'s Service Ribbon'),
            AchievementType::TROOPED_25 => __('achievements.Dark Side Devotion Medal'),
            AchievementType::TROOPED_50 => __('achievements.Marauder\'s Medal of Fury'),
            AchievementType::TROOPED_75 => __('achievements.Inquisitor\'s Service Cross'),
            AchievementType::TROOPED_100 => __('achievements.Korriban Century Bar'),
            AchievementType::TROOPED_150 => __('achievements.Byss Campaign Star'),
            AchievementType::TROOPED_200 => __('achievements.Order of the Shadow Wing'),
            AchievementType::TROOPED_250 => __('achievements.Dark Council Merit Badge'),
            AchievementType::TROOPED_300 => __('achievements.Sith Lord\'s Citation'),
            AchievementType::TROOPED_400 => __('achievements.Medal of the Emperor Reborn'),
            AchievementType::TROOPED_500 => __('achievements.Honor of the Dark Empire'),
            AchievementType::TROOPED_501 => __('achievements.Emperor\'s Hand - Dark Honor'),
            default => null,
        };
    }

    private static function droidBuildersTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.Builder\'s First Assembly Badge'),
            AchievementType::TROOPED_10 => __('achievements.Astromech Service Ribbon'),
            AchievementType::TROOPED_25 => __('achievements.Droid Systems Crest'),
            AchievementType::TROOPED_50 => __('achievements.Master Fabricator\'s Citation'),
            AchievementType::TROOPED_75 => __('achievements.Veteran Builder\'s Mark'),
            AchievementType::TROOPED_100 => __('achievements.Droid Architect Recognition Bar'),
            AchievementType::TROOPED_150 => __('achievements.Engineering Excellence Star'),
            AchievementType::TROOPED_200 => __('achievements.Master Technician\'s Wing'),
            AchievementType::TROOPED_250 => __('achievements.Droid Council Merit Badge'),
            AchievementType::TROOPED_300 => __('achievements.Grand Engineer\'s Citation'),
            AchievementType::TROOPED_400 => __('achievements.Droid Innovation Medal'),
            AchievementType::TROOPED_500 => __('achievements.Honor of the Droid Forge'),
            AchievementType::TROOPED_501 => __('achievements.R2\'s Legacy - Master Builder'),
            default => null,
        };
    }

    private static function saberGuildTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.Initiate Saber Path Ribbon'),
            AchievementType::TROOPED_10 => __('achievements.Temple Apprentice Service Mark'),
            AchievementType::TROOPED_25 => __('achievements.Saber Form Advancement Medal'),
            AchievementType::TROOPED_50 => __('achievements.Knight\'s Valor Citation'),
            AchievementType::TROOPED_75 => __('achievements.Temple Guardian Service Cross'),
            AchievementType::TROOPED_100 => __('achievements.Saber Mastery Bar'),
            AchievementType::TROOPED_150 => __('achievements.Order of the Crystal Star'),
            AchievementType::TROOPED_200 => __('achievements.Order of the Temple Wing'),
            AchievementType::TROOPED_250 => __('achievements.High Council Saber Merit'),
            AchievementType::TROOPED_300 => __('achievements.Grand Temple Citation'),
            AchievementType::TROOPED_400 => __('achievements.Crystal Focus Honor Medal'),
            AchievementType::TROOPED_500 => __('achievements.Honor of the Saber Order'),
            AchievementType::TROOPED_501 => __('achievements.Skywalker\'s Legacy - Temple Honor'),
            default => null,
        };
    }

    private static function galacticAcademyTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.Cadet First Mission Badge'),
            AchievementType::TROOPED_10 => __('achievements.Junior Service Star'),
            AchievementType::TROOPED_25 => __('achievements.Senior Cadet Achievement Medal'),
            AchievementType::TROOPED_50 => __('achievements.Academy Merit of Distinction'),
            AchievementType::TROOPED_75 => __('achievements.Advanced Cadet Honor'),
            AchievementType::TROOPED_100 => __('achievements.Master Cadet Recognition Bar'),
            AchievementType::TROOPED_150 => __('achievements.Academy Leadership Star'),
            AchievementType::TROOPED_200 => __('achievements.Distinguished Academy Order'),
            AchievementType::TROOPED_250 => __('achievements.Academy Excellence Crest'),
            AchievementType::TROOPED_300 => __('achievements.Grand Scholar\'s Citation'),
            AchievementType::TROOPED_400 => __('achievements.Galactic Achievement Medal'),
            AchievementType::TROOPED_500 => __('achievements.Academy Grand Honor'),
            AchievementType::TROOPED_501 => __('achievements.Yoda\'s Legacy - Academy Honor'),
            default => null,
        };
    }

    private static function allClubsTitle(AchievementType $type): ?string
    {
        return match ($type)
        {
            AchievementType::FIRST_TROOP => __('achievements.First Muster Citation'),
            AchievementType::TROOPED_10 => __('achievements.Galactic Service Ribbon'),
            AchievementType::TROOPED_25 => __('achievements.Galactic Duty Medal'),
            AchievementType::TROOPED_50 => __('achievements.Galactic Medal of Valor'),
            AchievementType::TROOPED_75 => __('achievements.Galactic Service Cross'),
            AchievementType::TROOPED_100 => __('achievements.Galactic Century Bar'),
            AchievementType::TROOPED_150 => __('achievements.Galactic Campaign Star'),
            AchievementType::TROOPED_200 => __('achievements.Order of the Galactic Wing'),
            AchievementType::TROOPED_250 => __('achievements.Galactic Unity Merit Badge'),
            AchievementType::TROOPED_300 => __('achievements.Hero of the Galaxy Citation'),
            AchievementType::TROOPED_400 => __('achievements.Medal of the Living Force'),
            AchievementType::TROOPED_500 => __('achievements.Honor of the Galaxy'),
            AchievementType::TROOPED_501 => __('achievements.One Galaxy - Legion of Honor'),
            default => null,
        };
    }
}
