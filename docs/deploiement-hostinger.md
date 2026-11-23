# GesKa — Mise en production sur Hostinger

À suivre à chaque nouvelle installation, et à vérifier après chaque déploiement.
Sans les étapes 2 (emails) et 4 (tâches planifiées), le site s'affiche mais des fonctions
clés ne marchent pas : mot de passe oublié, alertes, rappels de restitution, corbeille.

---

## 1. Base de données

La base de production doit être une copie de **`bd_geska`**, la base à jour.
Les bases locales `geska` et `geska_app` sont celles de l'ancienne maquette PHP : les
importer provoque des erreurs du type `Unknown column 'declarations.deleted_at'`, même si
`php artisan migrate:status` affiche toutes les migrations comme faites.

1. En local (WAMP démarré) : phpMyAdmin → base `bd_geska` → **Exporter** (format SQL).
2. Sur Hostinger : phpMyAdmin → **sauvegarder** la base actuelle (Exporter), puis la vider
   (cocher toutes les tables → Supprimer).
3. **Importer** l'export de `bd_geska`.
4. En SSH, vérifier : `php artisan migrate:status` (tout doit être « Ran »), puis
   `php artisan migrate --force` lors des déploiements suivants, pour appliquer les
   nouvelles migrations.

Activer les **sauvegardes automatiques** de Hostinger (ou exporter la base chaque semaine) :
les déclarations des utilisateurs ne peuvent pas être refaites.

---

## 2. Fichier `.env` de production

Partir de `.env.example` et remplacer ces valeurs (les autres peuvent rester telles quelles).

```dotenv
APP_NAME=GesKa
APP_ENV=production
APP_DEBUG=false                     # jamais true en ligne : la page d'erreur montrerait la base et le SQL
APP_URL=https://votre-domaine.bf    # l'adresse exacte du site, en https
APP_KEY=                            # générée une fois : php artisan key:generate (ne plus la changer ensuite)

LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1                   # ou l'hôte indiqué par Hostinger (rubrique Bases de données)
DB_PORT=3306
DB_DATABASE=u789406397_xxxxx        # nom complet de la base Hostinger
DB_USERNAME=u789406397_xxxxx
DB_PASSWORD=********

SESSION_SECURE_COOKIE=true          # cookie de session envoyé en https uniquement

# Emails : serveur SMTP de Hostinger, avec une adresse créée dans hPanel → Emails
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@votre-domaine.bf
MAIL_PASSWORD=********
MAIL_FROM_ADDRESS="no-reply@votre-domaine.bf"   # doit être la même adresse que MAIL_USERNAME
MAIL_FROM_NAME="GesKa"

# Adresse publique de l'équipe (pied de page, page Contact, pages d'erreur)
GESKA_CONTACT_EMAIL=contact@votre-domaine.bf
```

Vérifier l'hôte et le port SMTP dans hPanel (Emails → Configuration) : si Hostinger indique
le port 587, mettre `MAIL_PORT=587` et `MAIL_SCHEME=smtp`.

**Tester l'envoi** une fois le `.env` en place (remplacer l'adresse) :

```bash
php artisan tinker --execute="Mail::raw('Test d envoi GesKa', fn (\$m) => \$m->to('vous@example.com')->subject('Test GesKa'));"
```

Puis essayer « Mot de passe oublié » sur le site : le code à 6 chiffres doit arriver.

---

## 3. Commandes après chaque déploiement

Dans le dossier du projet, en SSH :

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link          # une seule fois : sans lui, les photos des objets ne s'affichent pas
php artisan optimize:clear
php artisan optimize              # met en cache la configuration, les routes et les vues
```

Les fichiers du dossier `public/build` (CSS et JavaScript) ne sont pas dans Git : lancer
`npm run build` en local et les envoyer avec le reste du projet.

### Les photos et `public/storage`

- `php artisan storage:link` crée `public/storage`, qui n'est **pas un vrai dossier** mais un
  raccourci vers `storage/app/public`. Le dossier `declarations` qu'on y voit est le **vrai
  dossier des photos** des objets : il est normal qu'il soit vide sur un serveur neuf. **Ne
  jamais le supprimer** : supprimer `public/storage/declarations` efface les photos.
- Les photos ne sont pas dans Git (`storage/app/public` est ignoré). En passant de local à
  Hostinger avec une base existante, copier aussi le contenu de `storage/app/public/declarations`
  (et `avatars` s'il existe) vers le même dossier sur le serveur, sinon les images des
  déclarations importées seront absentes.

Le domaine doit pointer sur le dossier **`public`** du projet, jamais sur sa racine (sinon le
fichier `.env` serait téléchargeable).

---

## 4. Tâches planifiées (cron)

Deux tâches tournent chaque jour (`routes/console.php`) :

- 09h00 : rappel aux propriétaires qui n'ont pas confirmé une restitution (après 3 puis 7 jours) ;
- chaque nuit : effacement des déclarations restées plus de 30 jours dans la corbeille.

Dans hPanel → **Avancé → Cron Jobs**, créer une tâche **toutes les minutes** :

```bash
/usr/bin/php /home/u789406397/domains/votre-domaine.bf/artisan schedule:run >> /dev/null 2>&1
```

Adapter le chemin au dossier réel du projet (commande `pwd` en SSH depuis ce dossier) ; le
chemin de PHP est indiqué par hPanel dans le formulaire de création.

Vérifier : `php artisan schedule:list` affiche les deux tâches et leur prochaine exécution.

Pas besoin de « queue worker » : les notifications et emails sont envoyés directement.

---

## 5. Vérifications finales

| Vérifier | Résultat attendu |
|---|---|
| Une adresse inconnue (`/test-404`) | la page « Page introuvable » de GesKa, pas une page technique |
| Une photo d'objet | elle s'affiche (sinon : `php artisan storage:link`) |
| « Mot de passe oublié » | le code arrive par email |
| `php artisan schedule:list` | les deux tâches quotidiennes |
| Le site en `http://` | redirigé vers `https://` (certificat SSL activé dans hPanel) |
