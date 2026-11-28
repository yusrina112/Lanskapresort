<?php

namespace App\Enums;

enum VillaStatus: string
{
    case Available = 'available';
    case Hidden = 'hidden';   // disembunyikan dari situs
    case Sold = 'sold';       // ditandai terjual manual oleh admin
}
