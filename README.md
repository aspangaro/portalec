# DoliCompta+ Expert (module Dolibarr `dolicomptaexpert`)

Portail destiné aux **experts-comptables** pour gérer à distance la comptabilité de leurs
clients équipés du module **AccountancyToolbox** (côté client, id module 432623).
Ce module est le côté portail de la suite DoliCompta+ : **id technique 432633 (+10 par rapport
au module AccountancyToolbox)**.

![Logo](img/logo_dolicomptaexpert.png)

## Fonctionnalités

- **Dossiers clients** : chaque client est enregistré avec l'URL de son Dolibarr et la clé API
  (chiffrée) d'un utilisateur technique dédié créé chez le client.
- **Indicateurs** : les indicateurs remontés par les boxes AccountancyToolbox du client sont
  affichés via un cache avec TTL (défaut 900 s), rafraîchi en arrière-plan par un cron.
- **Comptabilité complète à distance** : journaux, écritures et balance par période, consultés
  page par page (jamais tout le dossier d'un coup), avec lettrage/délettrage à distance.
- **Révision & télédéclaration** : suivi des révisions et poussée des informations de
  télédéclaration vers le Dolibarr du client.
- **Sécurité** :
  - clés API stockées chiffrées (dolEncrypt), jamais réaffichées ni loguées ;
  - https forcé vers les instances clients ;
  - signature HMAC-SHA256 + timestamp anti-replay sur chaque appel (voir `docs/CLIENT_API_CONTRACT.md`) ;
  - permissions fines (lecture, écriture comptabilité, révision, setup) ;
  - journal d'audit de toutes les opérations (`llx_dolicomptaexpert_synclog`).
- **Performance** : cache DB par (client, ressource, paramètres) avec TTL, pagination côté API,
  purge ciblée après chaque écriture.

## Installation

Copier le module dans `htdocs/custom/dolicomptaexpert/` puis l'activer dans
`Accueil → Configuration → Modules`. Les tables SQL sont créées à l'activation
(`sql/llx_dolicomptaexpert_*.sql`).

Côté client : activer AccountancyToolbox, créer un utilisateur technique avec les droits API
AccountancyToolbox (voir `docs/CLIENT_API_CONTRACT.md`), et coller sa clé API dans le dossier
client du portail.

## Structure

```
core/modules/modDoliComptaExpert.class.php   Descripteur (id 432633)
class/          Client dossier, connecteur API sécurisé, cache, cron
lib/            Helpers (onglets, statuts)
sql/            Tables client / cache / révision / journal de synchro
tabs/           Indicateurs, journaux, balance, révision & télédéclaration
admin/setup.php Paramètres (TTL, timeout, pagination)
docs/           Contrat d'API avec le module client AccountancyToolbox
```

## Évolutions nécessaires du module client (AccountancyToolbox)

Voir [docs/CLIENT_API_CONTRACT.md](docs/CLIENT_API_CONTRACT.md) : endpoints `portal/ping`,
`portal/indicators`, `portal/declaration`, `export/fec`, et vérification des en-têtes
HMAC `X-Portal-*`.

## v0.2 — Cabinet (GI) features

The firm itself uses a classic Dolibarr as internal management, hosting the portal module:

- **Accès collaborateurs par dossier** : chaque dossier peut être affecté à un
  collaborateur (comme les commerciaux d'un tiers). Un collaborateur ne voit que ses
  dossiers (ou ceux des tiers dont il est commercial). Voir `canBeAccessedBy()` /
  `fetchAllVisible()` dans `class/dolicomptaexpertclient.class.php`.
- **Widgets d'accueil** : `core/boxes/` — mes dossiers (avec statut à jour / échéances à
  traiter), prochaines échéances, prochaines échéances juridiques.
- **Échéances** : `deadlines.php` agrège les échéances fiscales de tous les dossiers
  (TVA CA3, IS, CFE, CVAE, DAS2) avec la répartition client/cabinet, marquage
  transmis/réalisé, et poussée de la référence de déclaration vers le Dolibarr client.
- **Lettres de mission** : `letters.php` — création préremplie avec un snapshot des
  indicateurs du dossier, génération ODT (`doctemplates/letter_of_mission.odt`,
  placeholders `{CLIENT_NAME}`, `{CA_CURRENT}`, ...), suivi brouillon → généré → envoyé → signé.
- **Juridique** : `legal.php` — suivi statuts, AG, capital, dirigeants, dépôts RCS avec
  prochaine échéance.
- **Déclarations** : la transmission au client suit la répartition des échéances (dossier
  du cabinet) via `POST portal/declaration`.
- **Révision** : sous-dossier `revision/` — cycle de révision par dossier et télédéclaration.
- **FEC** : onglet `tabs/fec.php` — import d'un FEC standard (18 colonnes, tabulé) pour
  les clients non Dolibarr ou pour initialiser un dossier venant d'un autre logiciel ;
  balance et écritures consultables page par page.
- **Thème** : couleurs du site DoliComptaPlus (teal #004D40, vert #4CAF50) via
  `css/dolicomptaexpert.css.php`.

## Numérotation des dossiers

Modèles de numérotation sur le même principe que les factures (Terre/Mercure/Mars),
nommés d'après des figures de la comptabilité — `core/modules/dolicomptaexpert/` :

- **Pacioli** (Luca Pacioli, père de la partie double) : séquentiel simple sur 6 chiffres,
  numéro de départ paramétrable (`DOLICOMPTAEXPERT_PACIOLI_START`). Exemple : `000123`.
- **Savary** (Jacques Savary, *Le Parfait Négociant*) : incrémentiel avec masque
  `{TTT}{AA}{0000}` — code établissement, année 2 chiffres, compteur 4 à 6 chiffres
  (`DOLICOMPTAEXPERT_SAVARY_MASK` / `_TTT`). Exemple : `LYO260001`.

Le modèle est sélectionné dans la configuration du module (constante
`DOLICOMPTAEXPERT_DOSSIER_ADDON`), appliqué à la création des dossiers, avec exemple
de la prochaine référence affiché dans le setup.
