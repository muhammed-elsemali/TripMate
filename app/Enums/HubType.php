<?php

namespace App\Enums;

/** The main kind of a station / pier. A hub can also serve other lines (e.g. Üsküdar: Marmaray + M5 + ferry). */
enum HubType: string
{
    case Tram = 'tram';
    case Metro = 'metro';
    case Funicular = 'funicular';
    case Marmaray = 'marmaray';
    case Ferry = 'ferry';
    case BusHub = 'bus_hub';
    case Airport = 'airport';   // IST / SAW: start or end only, never a stop in a plan
}
