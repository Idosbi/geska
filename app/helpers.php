<?php

use App\Support\Space;

if (! function_exists('space_route')) {
    /**
     * URL d'une route de l'espace de l'utilisateur connecté (citoyen ou
     * autorité) : space_route('lost') → /citoyen/objets-perdus ou /autorite/objets-perdus.
     *
     * @param mixed $parameters
     */
    function space_route(string $name, $parameters = [], bool $absolute = true): string
    {
        return Space::route($name, $parameters, $absolute);
    }
}
