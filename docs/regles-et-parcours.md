# GesKa — Règles métier et parcours validés

Document de référence pour la réécriture Laravel de GesKa. Il rassemble ce qui a été
validé dans la maquette PHP (`c:\wamp64\www\geska`, qui reste la référence visuelle)
et les décisions prises au passage à Laravel (29/09/2026).

En cas de doute pendant le développement, **ce document fait foi** ; s'il faut changer
une règle, on le met à jour d'abord.

---

## 1. Périmètre de la version 1

| Inclus en v1 | Plus tard |
|---|---|
| Espace public (visiteurs) | Admin complet (statistiques, gestion globale des déclarations) |
| Espace citoyen complet | Envoi réel des notifications WhatsApp |
| Espace autorité (construit à partir de l'espace citoyen, section 15) | |
| Mini-admin : suppressions de compte, avis, messages à l'équipe, comptes autorité | |

**Principe de conception** : l'espace autorité est « l'espace citoyen avec des options en
plus ». Tout ce qui est commun (déclarations, statuts, rapprochement, restitution, cartes,
formulaires, layout) est écrit **une seule fois** ; les différences de rôle passent par
des Policies, des Form Requests et la configuration du menu, pas par du code dupliqué.

---

## 2. Rôles

| Rôle | Création du compte | Espace |
|---|---|---|
| Visiteur | — | Pages publiques |
| Citoyen | Inscription libre | `/citoyen/...` |
| Autorité (police, gendarmerie) | **Uniquement par l'admin** (personne ne doit pouvoir usurper un statut officiel) | `/autorite/...` |
| Admin | En base / commande artisan | `/admin/...` |

- Un seul formulaire de connexion pour tous les rôles : l'identifiant saisi (email, ou
  numéro de téléphone pour un citoyen) détermine le compte, puis on redirige vers l'espace
  du rôle.
- **Déclarer nécessite un compte** (décision Laravel) : plus de déclaration anonyme.

---

## 3. Catégories d'objets et identifiants

Trois catégories, **dans cet ordre** partout dans l'interface :

| Catégorie | Identifiant | Format accepté | Exemple affiché dans le champ |
|---|---|---|---|
| Téléphone | IMEI | 14 à 16 chiffres, aucune lettre | `IMEI : XXXXXXXXXXXXXXX` |
| Ordinateur | Adresse MAC | `AA:BB:CC:DD:EE:FF` (6 paires hexadécimales, séparateur `:` ou `-`) | `Adresse MAC : XX:XX:XX:XX:XX:XX` |
| Pièce d'identité | Numéro de la pièce | Lettres et chiffres uniquement, voir ci-dessous | `Ex : B123456789` |

### Pièces d'identité

| Type | Longueur du numéro |
|---|---|
| CNIB | 9 à 15 caractères |
| Passeport | 4 à 15 |
| Permis de conduire | 4 à 15 |
| Carte professionnelle | 4 à 15 |
| Autre pièce | 4 à 15 |

- Le numéro est **normalisé** avant tout usage : majuscules, sans espaces ni tirets
  (`b123 456-789` → `B123456789`).
- Une pièce d'identité n'a **ni nom d'objet, ni description, ni photo** (données
  personnelles). Son titre est son type (« CNIB », « Passeport »...).
- Une pièce d'identité ne peut être déclarée que **perdue** ou **trouvée**, jamais
  « C'est à moi ».

### Aide sous le champ identifiant (formulaires de déclaration)

| | Objet **perdu** (plus en main) | Objet **trouvé** / C'est à moi (en main) |
|---|---|---|
| Téléphone | L'IMEI est inscrit sur le carton d'emballage du téléphone (ou sur la facture d'achat). | Composez *#06# sur le téléphone pour afficher son IMEI. |
| Ordinateur | L'adresse MAC figure souvent sur l'étiquette sous l'ordinateur ou sur son carton. | Elle se trouve dans les paramètres Wi-Fi de l'ordinateur (section « À propos » ou « État »). |

---

## 4. Déclarations : types et statuts

| Type | Sens | Statuts possibles |
|---|---|---|
| `lost` (perdu) | J'ai perdu un objet | `searching` (recherché) → `found` (retrouvé par moi) ou `in_progress` (restitution) → `returned` (restitué) |
| `found` (trouvé) | J'ai trouvé un objet | `found` → `in_progress` → `returned` |
| `mine` (C'est à moi) | Fiche de propriété d'un objet que je possède | `owned` (à moi) ↔ `lost` (déclaré perdu) |

Les anciennes valeurs de la maquette `verify`, `flagged`, `safe` ne sont pas reprises.

### Règles communes

- Le **numéro (IMEI / MAC / pièce) est obligatoire** pour toute déclaration — perdu, trouvé
  ou C'est à moi, citoyen ou autorité (décision du 1er octobre 2026) : vérification,
  rapprochement et restitution reposent sur lui. Sans numéro, pas de déclaration.
- Le **numéro (IMEI / MAC / pièce) est figé** après la déclaration (anti-fraude) : il ne
  fait pas partie de ce qu'on peut modifier.
- Les **coordonnées du déclarant** (nom, téléphone, email) viennent **toujours de son
  compte**, ajoutées côté serveur. Le formulaire ne les affiche pas et le serveur ignore
  ce qui serait envoyé.
- « C'est à moi » exige en plus une **photo de preuve de possession** (facture, capture
  d'achat, photo de l'objet en main).
- Une autorité ne peut pas déclarer « C'est à moi ». Ses déclarations sont marquées
  « signalement officiel » avec le nom du service — déduits de la session, jamais du
  formulaire.
- **Une seule perte en cours** (`searching` ou `in_progress`) par objet (même numéro) et
  par déclarant.
- Villes : les 13 chefs-lieux de région du Burkina Faso (Ouagadougou, Bobo-Dioulasso,
  Koudougou, Ouahigouya, Banfora, Kaya, Tenkodogo, Fada N'Gourma, Dédougou, Gaoua, Dori,
  Manga, Ziniaré). Liste unique utilisée partout.

### Modifier une déclaration (nouveau en Laravel)

- Modifiable par son auteur : nom de l'objet, description, lieu, ville, date, photo.
- Jamais modifiable : type, catégorie, **numéro**.
- Impossible pendant une restitution (`in_progress`) et après (`returned`).

### Supprimer une déclaration

- Par son auteur, avec confirmation.
- **Objet trouvé** (décision du 17 novembre 2026) : une fenêtre demande **la raison** de la
  suppression, obligatoire — « Je l'ai rendu directement à son propriétaire », « Je l'ai
  remis à la police ou à la gendarmerie » (pas pour une autorité), « Je me suis trompé en le
  déclarant », ou « Autre raison » à préciser (10 caractères min.). Quelqu'un cherche
  peut-être cet objet : il n'est pas effacé mais placé dans la **corbeille de l'admin**
  avec le motif « Supprimé par le déclarant : … », restaurable `geska.trash_days` jours,
  puis effacé. Une perte ou une fiche C'est à moi se supprime toujours définitivement,
  sans raison.
- Interdit pendant une restitution, et pour une fiche « C'est à moi » dont l'objet est
  actuellement déclaré perdu.
- Supprimer une perte en cours (par son auteur ou par l'équipe) remet sa fiche « C'est à
  moi » à « À moi » ; la restaurer depuis la corbeille la repasse à « Perdu ».
- Une photo partagée (perte déclarée depuis une fiche) n'est effacée du disque que
  lorsque plus aucune déclaration ne l'utilise.

---

## 5. Cycle C'est à moi → perdu → retrouvé

```
C'est à moi (owned) ──[« Je l'ai perdu »]──► Objets perdus (searching)
        ▲                                            │
        └──[« Retrouvé » ou restitution terminée]────┘
```

1. **« Je l'ai perdu »** (fenêtre d'une fiche C'est à moi) : petite fenêtre avec la date,
   la ville et le lieu, pré-remplis avec ceux de la dernière perte et modifiables. Si la
   dernière perte avait été marquée retrouvée (erreur), elle est rouverte avec ces
   informations ; sinon une nouvelle perte est créée à partir de la fiche (numéro,
   photo, description). Le rapprochement est relancé.
   Le formulaire complet reste possible (« Nouvelle déclaration » ou numéro reconnu).
2. **Pendant la perte** : l'objet apparaît dans Objets perdus et **quitte la liste C'est à
   moi** (décision du 2 octobre 2026) : cette liste, et son compteur, ne montrent que les
   objets que le citoyen a en main. La fiche n'est pas supprimée : elle reste consultable
   depuis la déclaration de perte (« Voir la fiche C'est à moi »), avec le message « Objet
   perdu », et ne peut ni être supprimée ni redéclarée perdue. L'objet revient dans la
   liste dès qu'il est retrouvé ou restitué.
3. **Pré-remplissage à la saisie du numéro** : dans le formulaire de perte, si le numéro
   saisi est celui d'une de *ses* fiches C'est à moi actives, on **propose** (sans
   remplir d'office) « Utiliser ses informations ».
4. **« Je l'ai retrouvé »** (fenêtre d'une perte recherchée), après confirmation :
   l'objet revient dans C'est à moi — sa fiche est réactivée, ou **créée
   automatiquement** à partir de la perte. S'il manque la photo ou le numéro, ils sont
   demandés dans la fenêtre de confirmation. Une pièce d'identité est seulement marquée
   retrouvée (jamais de fiche).
   **Si quelqu'un a déclaré l'objet trouvé** (correspondance) : la fenêtre demande
   « Est-ce cette personne qui vous l'a rendu ? » — **Oui** termine la restitution tout de
   suite (perte et objet trouvé « restitués », le trouveur est prévenu, l'objet revient
   dans C'est à moi) ; **Non, je l'ai retrouvé moi-même** enregistre directement. Si
   l'objet trouvé porte **le même numéro**, c'est forcément le même objet : seul « Oui, je
   l'ai récupéré » est proposé, pour que l'objet trouvé soit clos en même temps (le serveur
   refuse « Je l'ai retrouvé » seul).
5. **Restitution terminée** : la fiche est réactivée, ou créée automatiquement si la perte
   a une photo et un numéro (pas une pièce d'identité). Sinon la notification « Restitution
   terminée » propose « Enregistrer dans C'est à moi » (formulaire pré-rempli, à compléter),
   qui rattache la perte à la nouvelle fiche.
6. **Où apparaît l'objet** : la liste Objets perdus ne montre que les pertes **en cours**
   (recherchées ou en restitution). Une perte close revenue dans C'est à moi n'y apparaît
   plus ; sans fiche (pièce d'identité, ou objet restitué sans photo ou sans numéro), elle
   passe dans le bloc repliable **« Pertes clôturées »** en bas de la page, avec son badge
   « Retrouvé » ou « Restitué ». Pour un téléphone ou un ordinateur, ce bloc et sa page
   détails proposent « Enregistrer dans C'est à moi » (formulaire pré-rempli).
7. **Historique de l'objet** : chaque changement (déclaré, correspondance, restitution
   lancée / confirmée / terminée, retrouvé, remis à perdu, enregistré dans C'est à moi)
   est inscrit avec sa date. Une fiche et toutes ses pertes partagent le même historique,
   affiché sur la page détails de l'objet.

Le compteur « Objets perdus » ne compte que les pertes en cours.

---

## 5 bis. Céder un objet (vente, don)

Décision du 29 décembre 2026. Un objet enregistré dans C'est à moi peut changer de
propriétaire **sans perdre son historique** : on peut ainsi suivre la chaîne de possession
d'un appareil.

1. Sur sa fiche, le propriétaire clique **« J'ai cédé cet objet »** et indique l'**email ou
   le téléphone du compte GesKa** du nouveau détenteur (compte citoyen obligatoire). Le
   message de confirmation ne donne que son prénom et l'initiale de son nom (« Awa O. »).
   Limite : 10 propositions par 10 minutes.
2. Le nouveau détenteur est prévenu (cloche + canal choisi). Sur la page de la cession, il
   vérifie l'objet et **son numéro** (*#06# pour un téléphone), puis **accepte** ou **refuse**.
   Sans acceptation, rien ne change. Sans réponse sous `geska.transfer_days` jours (7), la
   cession expire. Le propriétaire peut l'annuler tant qu'elle est en attente.
3. À l'acceptation, **la même fiche** passe à son nom, avec tout son historique et une ligne
   « Cédé ». La preuve de possession de l'ancien propriétaire (photo, description) est
   retirée de la fiche et gardée pour l'équipe ; le nouveau détenteur peut joindre la sienne
   (facultatif). L'ancien propriétaire est prévenu.
4. **Impossible** pour un objet déclaré perdu ou en restitution, et une seule cession en
   attente à la fois. Une pièce d'identité n'a pas de fiche, donc pas de cession.

**Qui voit quoi**

| | Nouveau détenteur | Ancien propriétaire | Admin, autorité |
|---|---|---|---|
| Historique de l'objet (événements, dates) | ✅ | jusqu'à la cession | ✅ |
| Noms des anciens propriétaires, de ceux qui ont rendu l'objet | ❌ | — | ✅ (chaîne complète) |
| Preuve de possession de l'ancien propriétaire | ❌ | — | ✅ (admin) |
| Nom du nouveau détenteur | — | ❌ (« Objets cédés » : objet, numéro, date) | ✅ |

- L'ancien propriétaire garde, dans C'est à moi, un bloc **« Objets cédés »** en lecture
  seule (trace en cas de litige). Ses anciennes pertes de l'objet restent les siennes : elles
  repassent dans ses « Pertes clôturées » et ne mènent plus à la fiche.
- « Je l'ai perdu » par le nouveau détenteur crée **sa** perte ; il ne rouvre jamais une perte
  de l'ancien propriétaire.
- Un acheteur qui tente d'enregistrer un numéro déjà enregistré par un autre est invité à
  **demander la cession au vendeur** (section 8).
- Modèle : table `ownership_transfers` (`App\Services\OwnershipTransferService`).

---

## 6. Rapprochement perdu ↔ trouvé

- **Dans les deux sens** (nouveau en Laravel) : à la création d'un objet trouvé on
  cherche une perte correspondante, **et** à la création d'une perte on cherche un objet
  trouvé correspondant (cas fréquent : la police enregistre une CNIB avant que son
  propriétaire déclare la perte).
- Toujours dans la **même catégorie**.
- **Pièce d'identité** : même type de pièce **et** numéro exact. Jamais sur le titre.
- **Téléphone / ordinateur** : numéro exact. Le rapprochement sur le nom de l'objet ne
  subsiste que pour les anciennes déclarations enregistrées sans numéro (il est obligatoire
  depuis le 1er octobre 2026).
- Le propriétaire de la perte est prévenu (cloche + canal choisi) par « Votre objet a
  peut-être été retrouvé ». Il voit la correspondance, peut répondre « Ce n'est pas mon
  objet » ou « C'est mon objet » (lance la restitution).
- **Nouveau** : les correspondances possibles sont aussi visibles sur la carte de l'objet
  perdu (badge « 1 correspondance possible »), pas seulement via la notification.

---

## 7. Restitution (confirmée par le propriétaire)

La déclaration de celui qui avait perdu l'objet fait foi : il n'y a plus de double
validation (décision du 1er octobre 2026).

1. Le propriétaire de la perte clique « C'est mon objet » sur une correspondance
   (confirmation : ses coordonnées seront communiquées au trouveur).
2. Les deux déclarations passent `in_progress` ; chaque partie voit alors les coordonnées
   de l'autre, pour convenir d'une remise en main propre.
3. **Le propriétaire seul** confirme « J'ai récupéré mon objet » (confirmation explicite).
   Le trouveur n'a rien à confirmer.
4. Aussitôt : les deux déclarations passent `returned`, la fiche C'est à moi éventuelle
   redevient « À moi », les deux parties sont notifiées.
5. Si le propriétaire oublie de confirmer, il reçoit un **rappel** après 3 jours, puis 7
   (`geska.restitution_reminder_days`, commande planifiée `geska:remind-restitutions`) —
   jamais le trouveur, qui n'a rien à confirmer. Au-delà, la restitution reste en cours :
   l'admin peut la clôturer ou l'annuler (section 14, « Restitutions bloquées »).
6. Raccourci : « Je l'ai retrouvé » → « Oui, c'est cette personne » (section 5) fait les
   étapes 1 à 4 d'un coup. Toutes ces écritures se font dans une **transaction**.

---

## 8. Vérification d'un numéro (public et tableau de bord)

- **Numéro exact uniquement**, pour toutes les catégories (décision Laravel : dans la
  maquette, un fragment d'IMEI suffisait encore — faille corrigée).
- Résultats, selon la situation et celui qui vérifie :

| Situation | Citoyen / visiteur (téléphone, ordinateur) | Pièce d'identité | Autorité |
|---|---|---|---|
| Déclaré **perdu** | 🔴 « Objet non recommandé » — déclaré perdu ou volé (ville, date) | « Pièce déclarée perdue » | « Déclaré perdu par X » + déclaration et coordonnées |
| Déclaré **trouvé** | 🟢 « Quelqu'un a déclaré avoir trouvé cet objet » (ville, date) — jamais « non recommandé » | « Pièce déclarée trouvée » | « Déclaré trouvé par X » + détails |
| Déclaré **trouvé**, mais fiche C'est à moi d'un autre | 🟠 « Déclaré trouvé, mais un propriétaire est enregistré » — ne pas l'acheter | — | « Déclaré trouvé par X » + détails des deux déclarations |
| Fiche C'est à moi d'un autre | 🔴 « Objet non recommandé » — a déjà un propriétaire | — | « Enregistré par X » + détails |
| Ma propre fiche C'est à moi | 🔵 « Cet objet vous appartient » | — | — |
| Aucune déclaration | ⚫ « Objet inconnu » | « Pièce inconnue » | idem |

- Un signalement perdu/volé l'emporte toujours sur une fiche C'est à moi.
- Une **perte en cours l'emporte aussi sur un objet trouvé**, même déclaré après elle
  (décision du 29 décembre 2026) : déclarer « trouvé » un objet volé ne doit pas le faire
  passer au vert. Seul l'auteur de la perte voit « Quelqu'un a déclaré avoir trouvé cet objet ».
- **Déclaré trouvé alors qu'un autre compte l'a enregistré** dans C'est à moi, sans perte
  déclarée (décision du 29 décembre 2026) : avertissement orange. Le message va au
  **propriétaire enregistré**, pas à celui qui dit avoir trouvé l'objet. Ce propriétaire est
  alerté dès la déclaration (`RegisteredObjectFound`) : « Je l'ai perdu » sur sa fiche lance
  le rapprochement. S'il vérifie lui-même le numéro, il voit le résultat vert habituel.
- **Objet de quelqu'un d'autre** (citoyen ou visiteur) : bouton **« Laisser un message »**
  directement dans le résultat (un visiteur donne son nom et son email), fiche C'est à moi
  comprise. C'est **le seul moyen** d'écrire à un déclarant (il n'y a plus de page
  Parcourir). Le message n'est possible qu'après avoir vérifié le numéro exact (mémorisé en session, par compte
  ou pour le visiteur). Invitation à **déclarer l'objet** (« Vous l'avez trouvé ? » /
  « C'est le vôtre ? ») : la déclaration sera rapprochée automatiquement ; un visiteur est
  invité à se connecter pour le faire.
- **Nom du déclarant** : affiché à un utilisateur connecté ; **jamais à un visiteur non
  connecté** ; jamais son téléphone ni son email (sauf autorité).
- Le déclarant est notifié « Votre objet a été vérifié » à **chaque vérification
  positive**, **sans savoir qui** : « par un visiteur non connecté » ou « par un
  utilisateur de GesKa », au plus une fois par 24 h pour une même personne (son compte, ou
  une empreinte de son adresse IP — table `declaration_consultations`).
- **Selon l'objet** (décision du 1er octobre 2026) : objet **perdu ou volé** → alerte
  **urgente** (« Alerte : votre objet perdu vient d'être vérifié », en rouge) ; objet
  **trouvé** → notification normale ; fiche **C'est à moi** → aucune notification, seulement
  une ligne dans l'historique de l'objet (« Numéro vérifié par... »).
- **Ville approximative** : la notification et l'historique indiquent d'où le numéro a été
  vérifié (« depuis Bobo-Dioulasso » ; pays précisé hors du Burkina Faso), déduite de
  l'adresse IP par un service externe (`geska.geoip.url`, `App\Support\IpLocation`). Seule
  la ville est enregistrée, jamais l'adresse. Approximatif : c'est la ville du fournisseur
  d'accès. Service en panne ou adresse locale : pas de ville, la vérification continue.
- **Numéro revendiqué par deux comptes** (décision du 1er octobre 2026). GesKa n'est pas
  habilité à juger qui dit vrai ni à authentifier une preuve : il refuse, et oriente.
  - Le formulaire de déclaration se remplit **par étapes** — 1. Identification (catégorie
    et numéro), 2. Description (marque, modèle, description, photo ; pas pour une pièce
    d'identité), 3. Lieu et date (pas pour C'est à moi) — avec « Suivant » / « Précédent »
    et la publication à la dernière étape seulement. Le numéro est **vérifié dès la
    saisie et au « Suivant » de l'étape 1** (`DeclareController::checkNumber`, 20 par
    minute) : mal formé, perte déjà en cours, ou revendiqué par un autre compte, on ne
    passe pas à la suite. Mêmes règles à l'enregistrement (`StoreDeclarationRequest`).
    Après un refus du serveur, le formulaire se rouvre sur l'étape du champ en erreur.
  - **Perte** sur un numéro enregistré « C'est à moi » par un autre : **refusée**. Le
    message propose de vérifier le numéro, d'**écrire au propriétaire** (conversation,
    section 9) et de s'adresser à la police ou à la gendarmerie avec sa preuve d'achat.
  - **C'est à moi** sur un numéro déclaré perdu par un autre : **refusé** ; « Si vous
    l'avez en main, prévenez son propriétaire » (qui reçoit l'alerte urgente).
  - **« Je l'ai retrouvé »** et la fin d'une restitution ne créent jamais de fiche sur un
    numéro déjà enregistré par un autre compte.
  - **Autorité** : jamais bloquée. Son signalement officiel « perdu / volé » **retire la
    fiche** du détenteur (corbeille de l'admin, restaurable si le service s'est trompé de
    numéro) et le prévient : « déclaré volé par [service]. Veuillez vous rendre à
    [service] pour en savoir plus. » Inscrit au journal. Une fiche que son propriétaire
    a lui-même déclarée perdue n'est pas retirée. La vérification du numéro affiche
    alors « Signalement officiel de [service] ».
- **Conseils de sécurité** joints à l'alerte urgente (notification ouverte, email, page de
  l'objet) : répondre depuis GesKa, ne jamais aller seul à un rendez-vous, ne jamais payer,
  prévenir la police ou la gendarmerie (`ObjectConsulted::ADVICE`).
- **Compteur** sur la page de l'objet : « Numéro vérifié N fois ces 7 derniers jours »,
  avec la date et la ville de la dernière vérification.
- Le résultat met en avant l'appel à écrire au déclarant (« Vous avez cet objet en main,
  ou on vous le propose à la vente ? Prévenez son propriétaire »).
- Jamais de notification ni de message pour son propre objet, ni pour une autorité (elle
  voit déjà la déclaration et le déclarant ; ne pas alerter pendant une enquête).

---

## 9. Visibilité des données

| Donnée | Public (aucune liste d'objets) | Après vérification du numéro exact | Restitution en cours | Admin / autorité |
|---|---|---|---|---|
| Titre, catégorie, ville, lieu, date, photo | ❌ | ✅ | ✅ | ✅ |
| Numéro (IMEI / MAC / pièce) | ❌ jamais | déjà connu du consultant | ✅ | ✅ |
| Nom du déclarant | ❌ | ✅ connecté · ❌ visiteur | ✅ | ✅ |
| Téléphone du déclarant | ❌ | ❌ (règle fixe) | ✅ | ✅ |
| Email du déclarant | ❌ | ❌ | ✅ | ✅ |

- Hors restitution, on contacte un déclarant uniquement par **« Laisser un message »**,
  après avoir vérifié le numéro exact de son objet ; le message ouvre une **conversation** (décision du 1er octobre 2026) : les deux personnes se
  répondent **sur GesKa**, dans leur boîte de réception, et **aucune ne voit l'email de
  l'autre** — ni à l'écran, ni dans les emails de notification (pas de `Reply-To`). Le
  déclarant voit le nom de celui qui lui écrit ; l'inverse jamais (« le déclarant »).
  Chacun peut signaler un message reçu.
- **Visiteur sans compte** : il n'a pas de boîte de réception. Les réponses du déclarant
  lui sont relayées par email, avec un **lien signé** vers sa conversation (elle seule),
  où il lit et répond. Sans signature valide : accès refusé.
- Modèle : un message `contact_messages` sans `parent_id` ouvre le fil, les réponses s'y
  rattachent (`App\Services\Conversation`).
- Pas de réglage « Confidentialité » par utilisateur : c'est une règle de la plateforme.

---

## 10. Notifications

| Événement | Destinataire | Lien |
|---|---|---|
| Correspondance trouvée | propriétaire de la perte | la page détails de sa perte |
| Objet enregistré (C'est à moi) déclaré trouvé par un autre (alerte urgente) | propriétaire de la fiche | la page détails de sa fiche |
| Message reçu dans une conversation (« Contacter », ou réponse) | l'autre participant | la conversation, dans la boîte de réception |
| Rappel « Avez-vous récupéré votre objet ? » (3 puis 7 jours après le lancement d'une restitution) | propriétaire de la perte | la page détails de sa perte |
| Objet consulté après vérification (anonyme, 1 fois / 24 h / consultant) | déclarant | la page détails |
| Restitution lancée | trouveur | la page détails de l'objet trouvé |
| Objet cédé (section 5 bis) | nouveau détenteur | la page de la cession (accepter ou refuser) |
| Cession acceptée ou refusée | ancien propriétaire | C'est à moi (« Objets cédés ») ou la fiche |
| Restitution terminée | les deux parties | propriétaire : C'est à moi, ou le formulaire « Enregistrer dans C'est à moi » (pièce d'identité : Objets perdus) ; trouveur : Objets restitués |

- La **cloche** du tableau de bord reçoit toujours tout (badge non lus, « Tout marquer
  lu », « Tout voir dans la boîte de réception ») ; cliquer une notification ouvre l'objet.
  La Vue d'ensemble affiche les 5 dernières. La liste complète est dans la **Boîte de
  réception** (section 12), avec les messages reçus.
- Hors site, par le **canal choisi** dans Gérer mon compte : email ou WhatsApp.
  WhatsApp n'est choisissable que si le numéro est déclaré WhatsApp ; en v1 le choix est
  enregistré mais l'envoi WhatsApp réel viendra plus tard (Laravel Notifications, canal à
  brancher). Si le numéro cesse d'être WhatsApp, le canal repasse automatiquement à email.
- Pas de préférences par événement en v1.

---

## 11. Compte citoyen

- **Inscription** : nom, prénom, ville, téléphone (+ case « sur WhatsApp »), email, mot de
  passe (8 caractères minimum). Email et téléphone uniques.
- **Connexion** : email ou numéro + mot de passe (le numéro ne connecte qu'un citoyen ; une
  autorité se connecte par email, son téléphone n'est qu'un contact du service). Anti-brute-force : 5 échecs → blocage
  30 s (clé IP + identifiant). Message d'erreur identique que le compte existe ou non.
- **Mot de passe oublié** : code à 6 chiffres envoyé par email, valable 15 minutes.
- **Mon profil** (depuis « Voir mon profil » en bas de la sidebar) : carte avec photo,
  nom, email, ville, téléphone (+ WhatsApp), « Membre depuis <mois année> ». Email et
  téléphone en lecture seule avec lien « Modifier » vers Gérer mon compte. Boutons
  « Changer la photo » (envoi immédiat, JPG/PNG/WebP, 2 Mo max) et « Modifier mon profil ».
- **Modifier mon profil** : nom, prénom, ville uniquement ; Annuler / Enregistrer.
- **Gérer mon compte** (rubrique de Paramètres), quatre blocs indépendants :
  email (**mot de passe actuel exigé**), téléphone + WhatsApp, canal de notification,
  mot de passe (actuel + nouveau + confirmation).
- **Mon avis** : note de 1 à 5 + message (10 caractères min.), plusieurs avis possibles,
  **publiés immédiatement** ; l'admin peut les masquer a posteriori. L'accueil en affiche
  3 au hasard parmi les publiés.
- **Supprimer mon compte** : demande avec mot de passe + confirmation, **validée par
  l'admin**. Demande impossible tant que :
  - une restitution est en cours ;
  - le citoyen a déclaré un objet trouvé qui n'a pas encore été restitué.

  Après validation : le compte et ses déclarations sont supprimés.

---

## 12. Espace citoyen — pages et interface

### Menu (sidebar)

Vue d'ensemble · **Mes objets** (Objets perdus, C'est à moi) · **Objets trouvés** (Objets
trouvés, Objets restitués) · Boîte de réception · Aide et support · Paramètres · Mon avis. En bas : avatar + nom, lien « Voir mon profil », Déconnexion
(pas de « Retour au site » ; le logo mène au tableau de bord : on ne quitte l'espace que par Déconnexion). Pages sans entrée de menu : Mon
profil, Modifier mon profil, Nouvelle déclaration, rubriques de Paramètres.

### Pages

| Page | Contenu |
|---|---|
| Vue d'ensemble | carte profil (photo, nom, membre depuis — pas d'email), vérification rapide d'un numéro, 4 compteurs cliquables, « Nouvelle déclaration », 5 dernières notifications |
| Objets perdus / C'est à moi / Objets trouvés / Objets restitués | **cartes, 3 par ligne** (2 tablette, 1 mobile) : photo ou icône de catégorie + badge de statut, titre, catégorie (« Pièce d'identité — CNIB »), lieu et date, numéro en gras, état de restitution. **Toute la carte mène à la page détails de l'objet** (`/citoyen/objets/{id}`) : détails, actions permises en bas des détails (confirmer la remise, Je l'ai retrouvé, Je l'ai perdu, supprimer), liens fiche ↔ perte, restitution en cours et coordonnées, correspondances, historique daté ; sur mobile, liens et restitution passent avant correspondances et historique |
| Objets restitués | les objets que j'ai trouvés **et** rendus (jamais mes propres pertes restituées) |
| Boîte de réception | onglets Tout / Notifications / Messages, compteurs de non-lus ; présentée comme une messagerie : **liste compacte** (une ligne par élément) et **élément ouvert à côté** (`?ouvrir=`), sur téléphone la liste puis l'élément en plein écran. Ouvrir un élément le marque lu sans quitter la boîte : une notification affiche son texte et un bouton « Voir l'objet » ; un message reçu via « Contacter » se lit là, avec réponse par email et signalement. La cloche et « Notifications récentes » ouvrent aussi la notification dans la boîte (plus directement l'objet). Une notification « Nouveau message » n'y apparaît pas en double du message ; « Tout marquer comme lu » |
| Nouvelle déclaration | depuis une liste : type fixé ; depuis la Vue d'ensemble : choix J'ai perdu / J'ai trouvé / C'est à moi puis formulaire (le choix reste modifiable) ; formulaire adapté à la catégorie (téléphone / ordinateur : numéro juste après la catégorie, puis **marque** (liste de suggestions, saisie libre) et **modèle** — facultatif pour un objet trouvé ; le titre affiché est « marque modèle » ; pièce d'identité : type + numéro, pas de marque/description/photo ; libellé du lieu « où vous l'avez égarée » / « où le propriétaire peut la récupérer ») ; date du jour par défaut, jamais future ; Annuler ; retour à la liste avec « Déclaration enregistrée » |
| Paramètres | carte Gérer mon compte ; « Supprimer mon compte » à part, en rouge |
| Aide et support (entrée du menu) | questions fréquentes + formulaire de contact de l'équipe (nom et email pré-remplis) |

### Règles d'interface

- **Confirmation avant tout changement** (statut, suppression, restitution, profil,
  compte, photo) : fenêtre au style du site, jamais `window.confirm`. Pour un objet, elle
  affiche un encadré avec son nom et son **numéro en gras**. Bouton rouge pour une
  suppression. Échap ou clic sur le fond = Annuler.
- **Détail d'un objet** : photo en entier (jamais recadrée) en petit format + bouton
  « Agrandir » (plein écran, fermeture au clic ou Échap).
- Après une redirection, le message de confirmation s'affiche sur la page d'arrivée.

---

## 13. Espace public

| Page | Contenu |
|---|---|
| Accueil `/` | hero avec vérification rapide, aide IMEI / MAC, chiffres réels (objets déclarés, restitués, citoyens, villes), 3 derniers avis publiés (prénom + initiale), appel à l'action |
| Vérifier `/verifier` | numéro exact, aucune donnée du déclarant ; 20 vérifications par minute, compteur commun avec la vue d'ensemble des espaces |
| ~~Parcourir~~ | **retirée** (décision du 10 octobre 2026) : aucune liste publique d'objets, `/parcourir` répond 404 ; on ne trouve un objet que par son numéro exact |
| « Laisser un message » | depuis le résultat de Vérifier (ou le formulaire de déclaration, numéro revendiqué), **seulement après avoir vérifié le numéro exact** — sinon 404 ; visiteur : nom + email ; connecté : ceux du compte ; message dans les Messages du déclarant ; jamais sa propre déclaration ; 5 messages / 10 min (`POST /declarations/{id}/contacter`) |
| FAQ `/faq` | même liste que « Aide et support » (`App\Support\Faq`) |
| À propos `/a-propos` | mission, valeurs, chiffres réels, équipe, partenaires |
| Contact `/contact` | message à l'équipe (nom, email, sujet, message ; connecté : compte), lu par l'admin ; 5 messages / 10 min |

### Pages d'erreur

Au style du site (`resources/views/errors`, gabarit `x-error-page`), en français, avec de
quoi repartir (Mon espace ou Accueil, Vérifier un numéro) et jamais de détail technique.

| Code | Quand | Ce que dit la page |
|---|---|---|
| 404 | adresse inconnue, déclaration supprimée, ancienne notification | « Page introuvable » : l'objet a peut-être été supprimé ou rendu |
| 404 | espace d'un autre rôle, objet ou conversation d'un autre compte (section 16) | la même page « Page introuvable », sans rien révéler |
| 403 | action refusée sur son propre objet (supprimer pendant une restitution) | « Action non autorisée » |
| 403 | lien de conversation d'un visiteur sans signature valide (section 9) | « Lien non valide » : rouvrir le lien du dernier email |
| 413 | photo trop lourde pour le serveur (au-delà de la limite d'envoi de PHP) | « Photo trop lourde » : revenir au formulaire, rien n'a été enregistré |
| 419 | formulaire resté ouvert trop longtemps | « Votre session a expiré » : revenir et recommencer, rien n'a été enregistré |
| 429 | limite de fréquence (vérifications, « Contacter », réponses, contact) | « Trop de tentatives », avec le délai avant de réessayer ; le compte n'est pas bloqué |
| 500 | erreur interne | « Un problème est survenu », email de contact |
| 503 | maintenance (`php artisan down`) | « GesKa est en maintenance » |

Les pages 500 et 503 sont autonomes (sans navbar ni pied de page) : elles ne dépendent ni
de la session ni de la base.

Navbar : liens en pilule, « Se connecter » ou « Mon espace », « Déclarer » (visiteur → connexion,
citoyen ou autorité → le formulaire de son espace, jamais pour l'admin) ; transparente sur les pages à
hero sombre, opaque au défilement.

---

## 14. Mini-admin (v1)

Même layout que l'espace citoyen (sidebar : Vue d'ensemble · **Modération** : Suppressions
de compte, Avis, Messages à l'équipe · **Comptes** : Comptes autorité), `/admin/...`.

- **Vue d'ensemble** : cartes « À traiter », chiffres clés (pertes, objets trouvés,
  restitutions, taux de pertes résolues, fiches C'est à moi, citoyens), évolution sur 30
  jours (déclarations, restitutions, inscriptions : un graphique par série), répartition
  par ville et par catégorie. Comptages réels uniquement.
- **Déclarations** : toutes (perdues, trouvées, C'est à moi), en tableau ; filtres type,
  statut, catégorie, ville, recherche (numéro compris) et déclarant (nom, email,
  téléphone, service) ; page détails (déclarant complet, restitution, historique avec
  l'auteur de chaque confirmation). **Modifier** : marque, modèle, description, photo,
  ville, lieu, date selon la catégorie et le type — **jamais le numéro ni le type** ;
  inscrit dans l'historique (« Modifié par l'équipe GesKa (champs) ») et le déclarant est
  prévenu. **Supprimer** : motif obligatoire transmis au déclarant ; impossible pendant
  une restitution en cours.
- **Restitutions bloquées** : restitutions en attente depuis **14 jours ou plus**
  (`geska.restitution_stale_days`), onglet « Toutes en cours » pour les autres. L'admin
  peut **clôturer** (même fin qu'après la confirmation du propriétaire : objets restitués, retour dans
  C'est à moi) ou **annuler** (la perte repart en recherche, l'objet trouvé redevient
  disponible, la restitution est retirée). Motif obligatoire, inscrit dans l'historique
  des deux objets et transmis aux deux parties. Compteur dans le menu et « À traiter ».
- **Suppressions de compte** : demandes en attente, les plus anciennes d'abord. **Valider**
  (compte, déclarations et photos supprimés, email de confirmation) — impossible si un
  blocage est apparu depuis la demande (restitution en cours, objet trouvé non rendu).
  **Refuser** avec un motif (10 caractères min.), transmis au citoyen ; la demande est annulée.
- **Avis** : tous / publiés / masqués ; masquer ou republier (confirmation).
- **Messages à l'équipe** (Contact, Aide et support ; jamais les « Contacter ») : répondre
  par email, marquer lu.
- **Utilisateurs** (citoyens) : recherche par nom, email ou téléphone ; état (actifs,
  suspendus, suppression demandée) ; ville. Fiche : profil complet, déclarations par type,
  restitutions terminées, ses déclarations (tableau), ses avis. **Suspendre** (motif
  obligatoire, envoyé par email ; refusé pendant une restitution en cours) : plus de
  connexion — une session ouverte est fermée à la requête suivante —, déclarations
  retirées des rapprochements (la vérification d'un numéro continue de
  signaler ses objets perdus). **Réactiver** : tout redevient visible, le citoyen est prévenu.
- **Mon compte** (admin) : email de connexion (mot de passe actuel exigé) et mot de passe ;
  mêmes blocs que « Gérer mon compte » des autres espaces (composants `x-account.*`).
- **Comptes autorité** : créer (nom du service, code `police-ouagadougou` unique, ville,
  email, mot de passe confirmé) ; **modifier** le nom, le code et la ville (le service ne le
  peut pas) ; supprimer avec ses signalements, sauf pendant une restitution. Le compte se connecte par email et arrive dans l'espace autorité.
  **Suspendre / réactiver** comme un citoyen (compte compromis : rien n'est supprimé) ;
  **réinitialiser le mot de passe** (les sessions ouvertes du service sont fermées).

### Contrôles de l'équipe (ajoutés après la v1)

- **Administrateurs** : créés par un administrateur uniquement (mot de passe de 12
  caractères, mot de passe actuel exigé). On ne supprime pas son propre compte : il en
  reste toujours un. Un administrateur ne peut pas être suspendu.
- **Double authentification** (Mon compte) : code à 6 chiffres d'une application (TOTP,
  `App\Support\Totp`), demandé après le mot de passe. Clé chiffrée en base, activée
  seulement après un premier code valide. Téléphone perdu : un autre administrateur la retire.
- **Corbeille** : une déclaration supprimée par l'équipe, ou un objet trouvé supprimé par
  son déclarant (avec sa raison, section 4), reste restaurable
  `geska.trash_days` jours (30), puis est effacée avec sa photo (`model:prune`, tâche
  planifiée quotidienne). Supprimée par son auteur, elle l'est définitivement.
- **Numéros en double** : un numéro déjà enregistré dans C'est à moi par un autre compte
  est **refusé** à la déclaration. Les doublons existants sont listés pour l'admin ; à la
  vérification, le premier enregistrement fait foi.
- **Messages signalés** : le destinataire d'un message « Contacter » peut le signaler
  (motif obligatoire). L'équipe ne lit que les messages signalés ; elle classe le
  signalement ou supprime le message, et suspend l'expéditeur depuis sa fiche.
- **Journal des actions** : chaque action de l'équipe (qui, quoi, sur qui, motif), en
  lecture seule, conservé même si le compte administrateur est supprimé.
- **Réglages** : villes, marques proposées, délais (restitution bloquée, corbeille), email
  de contact et FAQ, enregistrés en base ; ils remplacent `config/geska.php`
  (`App\Support\Settings`).
- **Export CSV** des déclarations et des citoyens, avec les filtres de la liste ; inscrit
  au journal.

## 15. Espace autorité

« L'espace citoyen avec des options en plus » : mêmes contrôleurs (`app/Http/Controllers/Space`),
vues (`resources/views/space`) et composants. Les routes communes sont déclarées une seule
fois pour `/citoyen` (`citizen.*`) et `/autorite` (`authority.*`) ; les liens passent par
`space_route()` / `App\Support\Space`, y compris dans les notifications (lien vers l'espace
du destinataire).

- **Listes en tableau** (Perdus / volés, Saisis / trouvés, Objets restitués, Parcourir) : un
  service peut avoir des centaines d'objets. Colonnes : miniature, objet, numéro, lieu, date,
  statut, suivi (correspondances, restitution en cours) — et le déclarant dans Parcourir ;
  un clic sur la ligne ouvre la page détails. Recherche (y compris par numéro), catégorie,
  ville, tri par date ; 25 lignes par page. Sur mobile : lignes compactes. Le citoyen garde
  les cartes (12 par page).
- **Menu** : Vue d'ensemble · Parcourir · **Signalements** (Perdus / volés, Saisis / trouvés,
  Objets restitués) · Boîte de réception · Aide et support · Paramètres. En bas : logo + nom du service,
  « Compte officiel ». Pas de page profil.
- **Déclarations** : toujours « Officiel » avec le nom du service ; libellés « Objet perdu /
  volé » et « Objet saisi / trouvé » ; **jamais « C'est à moi »** (formulaire et serveur),
  jamais de fiche créée par « Je l'ai retrouvé » ou une restitution ; pas de « Je l'ai perdu ».
- **Restitution** : même circuit qu'entre citoyens (section 7) : seul le propriétaire de la
  perte confirme, depuis son espace, avoir récupéré son objet — le service qui a saisi ou
  trouvé l'objet n'a rien à confirmer, et inversement quand la perte est signalée par le
  service ; le téléphone du service est communiqué à l'autre partie.
- **Tous mes signalements** (`/autorite/parcourir`) : pour le moment, uniquement les objets
  déclarés par son service (perdus / volés et saisis / trouvés, tous statuts) en un seul
  tableau, avec la **recherche par numéro** ; chaque ligne mène à sa page détails. Les
  objets des citoyens restent accessibles par la vérification d'un numéro.
- **Vérification** (vue d'ensemble, ou `/verifier` connecté) : en plus du résultat, la
  déclaration trouvée (type, statut, lieu, date) et son déclarant.
- **Paramètres › Gérer mon compte** : bloc « Mon service » (logo modifiable ; nom, code et
  ville **en lecture seule**, modifiables par l'admin uniquement car ils garantissent
  l'identité officielle), téléphone du service (facultatif, jamais identifiant de connexion),
  email (mot de passe exigé), mot de passe, canal de notification. Pas de suppression de
  compte : c'est l'admin qui supprime un compte autorité.

---

## 16. Sécurité (à conserver)

**Introuvable plutôt que refusé** (décision du 2 octobre 2026) : ce qui appartient à un
autre répond **404**, exactement comme une adresse qui n'existe pas — jamais « accès
refusé », qui confirmerait que la page existe. Cela vaut pour l'espace d'un autre rôle
(`EnsureRole`), la déclaration d'un autre compte (`DeclarationPolicy`, « Je l'ai
retrouvé », « Je l'ai perdu », correspondances), la restitution et la conversation
auxquelles on ne participe pas. Aucun message du type « ne vous appartient pas ». Restent
en 403 : le lien de conversation d'un visiteur à la signature invalide (il doit savoir
qu'il faut rouvrir le lien de son email) et une action refusée sur **son propre** objet
(supprimer pendant une restitution). Un visiteur non connecté reste redirigé vers la
connexion.

CSRF sur toutes les requêtes d'écriture · mots de passe hachés · contrôle d'accès côté
serveur sur chaque ressource (Policies) · ID de session régénéré à la connexion · cookie
de session HttpOnly / SameSite=Lax / Secure en HTTPS · échappement systématique ·
aucune trace SQL renvoyée au client en production · `official` / `authority_name` jamais
acceptés du client · mode strict MySQL (une valeur invalide doit provoquer une erreur,
jamais être enregistrée vide).
