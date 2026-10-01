<?php

namespace App\Models;

use App\Enums\NotifyChannel;
use App\Enums\Role;
use App\Support\Phone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Compte GesKa : citoyen, autorité ou admin (docs/regles-et-parcours.md, sections 2 et 11).
 *
 * @property Role $role
 * @property NotifyChannel $notify_channel
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * `role`, `authority_*` et `deletion_requested_at` ne sont volontairement
     * pas assignables en masse : jamais fournis par un formulaire utilisateur.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'city',
        'phone',
        'phone_is_whatsapp',
        'notify_channel',
        'email',
        'password',
    ];

    /**
     * Mêmes valeurs par défaut qu'en base, disponibles avant l'enregistrement.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'citizen',
        'notify_channel' => 'email',
        'phone_is_whatsapp' => false,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'notify_channel' => NotifyChannel::class,
            'phone_is_whatsapp' => 'boolean',
            'email_verified_at' => 'datetime',
            'onboarded_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** Double authentification active : un code est demandé après le mot de passe */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Nom affiché : "Prénom Nom" pour un citoyen, nom du service pour une
     * autorité, "Administrateur" pour l'admin.
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => match ($this->role) {
            Role::Authority => $this->authority_name ?? $this->email,
            Role::Admin => 'Administrateur',
            default => trim("{$this->first_name} {$this->last_name}"),
        });
    }

    /** Téléphone toujours enregistré normalisé (+226XXXXXXXX) : sert d'identifiant de connexion */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => Phone::normalize($value));
    }

    /**
     * Espace d'accueil du compte après connexion (nom de route). Chaque
     * espace est protégé par le middleware `role`.
     */
    public function homeRoute(): string
    {
        return match ($this->role) {
            Role::Authority => 'authority.home',
            Role::Admin => 'admin.home',
            default => 'citizen.home',
        };
    }

    /** Initiales pour l'avatar par défaut (ex. "TL") */
    protected function initials(): Attribute
    {
        return Attribute::get(fn () => mb_strtoupper(
            mb_substr($this->first_name ?? $this->name, 0, 1).mb_substr($this->last_name ?? '', 0, 1)
        ));
    }

    /** Suspendu par l'admin : plus de connexion, déclarations masquées (section 14) */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function isCitizen(): bool
    {
        return $this->role === Role::Citizen;
    }

    public function isAuthority(): bool
    {
        return $this->role === Role::Authority;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** WhatsApp n'est choisissable comme canal que si le numéro est déclaré WhatsApp */
    public function canUseWhatsapp(): bool
    {
        return $this->phone && $this->phone_is_whatsapp;
    }

    /** @return HasMany<Declaration, $this> */
    public function declarations(): HasMany
    {
        return $this->hasMany(Declaration::class);
    }

    /** @return HasMany<Testimonial, $this> */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }
}
