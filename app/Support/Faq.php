<?php

namespace App\Support;

/**
 * Questions fréquentes : une seule liste pour la page publique FAQ et
 * « Aide et support » de l'espace citoyen. Les réponses suivent les règles
 * de docs/regles-et-parcours.md ; à mettre à jour avec elles. L'admin peut
 * remplacer la liste depuis Réglages (config geska.faq).
 */
final class Faq
{
    /**
     * @return list<array{q: string, a: string}>
     */
    public static function items(): array
    {
        return config('geska.faq') ?: self::defaults();
    }

    /**
     * @return list<array{q: string, a: string}>
     */
    public static function defaults(): array
    {
        return [
            ['q' => "Qu'est-ce que GesKa ?",
             'a' => "Une plateforme qui aide les habitants du Burkina Faso à retrouver leurs objets perdus (téléphones, ordinateurs, pièces d'identité), à signaler les objets trouvés, et à vérifier qu'un appareil d'occasion n'a pas été déclaré perdu ou volé avant de l'acheter."],
            ['q' => 'GesKa est-il gratuit ?',
             'a' => "Oui : la création d'un compte, les déclarations et la vérification d'un numéro sont entièrement gratuites."],
            ['q' => 'Comment déclarer un objet perdu ou trouvé ?',
             'a' => "Créez un compte, puis cliquez sur « Déclarer ». Choisissez la catégorie, indiquez le numéro si vous le connaissez, la marque et le modèle, le lieu et la date. GesKa rapproche automatiquement les objets perdus et trouvés et vous prévient en cas de correspondance."],
            ['q' => "Comment vérifier un appareil avant de l'acheter ?",
             'a' => "Sur la page « Vérifier », saisissez le numéro exact (IMEI d'un téléphone, adresse MAC d'un ordinateur). GesKa indique si l'objet a été déclaré perdu ou volé, s'il appartient déjà à quelqu'un, ou s'il est inconnu. Un fragment de numéro ne suffit pas."],
            ['q' => "Où trouver l'IMEI de mon téléphone ?",
             'a' => "Composez *#06# sur le téléphone. S'il est perdu, l'IMEI est inscrit sur le carton d'emballage ou sur la facture d'achat."],
            ['q' => "Où trouver l'adresse MAC de mon ordinateur ?",
             'a' => "Dans les paramètres Wi-Fi de l'ordinateur (section « À propos » ou « État »). Elle figure souvent aussi sur l'étiquette sous l'ordinateur."],
            ['q' => 'Pourquoi enregistrer mes objets dans « C\'est à moi » ?',
             'a' => "Un objet enregistré est reconnu si quelqu'un vérifie son numéro avant de l'acheter. En cas de perte, vous le déclarez perdu en un clic, et quand vous le retrouvez il revient tout seul dans « C'est à moi »."],
            ['q' => 'Comment se passe une restitution ?',
             'a' => "Quand un objet trouvé correspond à votre perte, vous confirmez que c'est le vôtre : vous voyez alors les coordonnées de l'autre personne pour convenir d'une remise. Dès que vous confirmez avoir récupéré votre objet, la restitution est terminée."],
            ['q' => 'Mes coordonnées sont-elles visibles par tout le monde ?',
             'a' => "Non. Celui qui vérifie le numéro de votre objet ne voit ni votre téléphone ni votre email : il peut seulement vous laisser un message, relayé par GesKa. Vos coordonnées ne sont partagées qu'avec l'autre partie d'une restitution."],
            ['q' => "Le numéro de ma pièce d'identité est-il public ?",
             'a' => "Jamais. Il sert uniquement à rapprocher une pièce perdue d'une pièce trouvée, et à la vérification par le numéro exact."],
            ['q' => 'Comment la police et la gendarmerie utilisent-elles GesKa ?',
             'a' => "Les autorités partenaires publient des signalements officiels, par exemple les pièces d'identité déposées au commissariat. Ils apparaissent avec le badge « Officiel » et sont rapprochés de vos déclarations de perte."],
            ['q' => "J'ai oublié mon mot de passe, que faire ?",
             'a' => "Sur la page de connexion, cliquez sur « Mot de passe oublié ? » et indiquez votre email ou votre numéro de téléphone : un code à 6 chiffres vous est envoyé pour choisir un nouveau mot de passe."],
        ];
    }
}
