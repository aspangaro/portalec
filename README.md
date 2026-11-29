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
