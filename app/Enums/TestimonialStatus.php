<?php

namespace App\Enums;

/** Avis citoyen : publié immédiatement, l'admin peut le masquer ensuite (section 11) */
enum TestimonialStatus: string
{
    case Published = 'published';
    case Hidden = 'hidden';
}
