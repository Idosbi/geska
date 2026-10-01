<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DuplicateIdentifiers;
use Illuminate\View\View;

/**
 * Numéros enregistrés dans "C'est à moi" par plusieurs comptes
 * (docs/regles-et-parcours.md, section 14) : l'admin vérifie qui est le vrai
 * propriétaire, puis supprime la fiche de trop ou suspend le compte.
 */
class DuplicateController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.duplicates', ['groups' => DuplicateIdentifiers::groups()]);
    }
}
