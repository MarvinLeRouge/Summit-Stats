🇫🇷 Version française | [🇬🇧 English version](api_endpoints.md)

---

# Endpoints API

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/api/login` | Aucune | Authentification par email et mot de passe, ouvre la session (cookie HttpOnly). Origine de l'application web uniquement, 400 sinon |
| `POST` | `/api/logout` | Session ou Bearer | Fermeture de la session, ou révocation du token Bearer utilisé |
| `POST` | `/api/activities` | Session ou Bearer | Import GPX + analyse automatique |
| `GET` | `/api/activities` | Session ou Bearer | Liste paginée (filtres disponibles) |
| `GET` | `/api/activities/{id}` | Session ou Bearer | Détail + segments |
| `PUT` | `/api/activities/{id}` | Session ou Bearer | Mise à jour des métadonnées |
| `DELETE` | `/api/activities/{id}` | Session ou Bearer | Suppression activité + fichier GPX |
| `POST` | `/api/activities/{id}/recalculate` | Session ou Bearer | Recalcul des stats depuis le GPX brut |
| `GET` | `/api/activities/{id}/track` | Session ou Bearer | Points GPS bruts (carte + profil altimétrique) |
| `GET` | `/api/stats` | Session ou Bearer | Données de progression pour graphes |
| `GET` | `/api/viewers` | Session ou Bearer | Comptes lecteurs avec qui le propriétaire peut partager (propriétaire uniquement, 403 pour un lecteur) |
| `PUT` | `/api/activities/{id}/viewers` | Session ou Bearer | Remplace les lecteurs avec qui l'activité est partagée, corps `{"viewer_ids": [..]}` (propriétaire de l'activité uniquement) |
| `POST` | `/api/{tunnelPath}` | Aucune | Relais Sentry des erreurs du navigateur, voir [opérations](../operations.fr.md#suivi-des-erreurs-sentry) |

Les routes d'activités et `/api/stats` ne voient que les activités que l'utilisateur connecté peut lire : les siennes, plus, pour un lecteur, celles partagées avec lui. Tout autre id d'activité répond `404`, comme une activité inexistante. Les écritures (import, modification, suppression, recalcul, partage) sont réservées au propriétaire de l'activité et répondent `403` à un lecteur. Le détail d'une activité inclut la liste `viewers` pour son propriétaire uniquement.

**Exemple : `/api/stats`**

```
GET /api/stats?metric=avg_ascent_speed_mh&type=trail&slope_min=15&slope_max=35&date_from=2024-01-01
```

```json
{
  "data": [
    { "date": "2024-03-15", "value": 423.5, "activity_title": "Aiguilles Rouges" },
    { "date": "2024-04-02", "value": 512.0, "activity_title": "Col de Balme" }
  ],
  "meta": { "metric": "avg_ascent_speed_mh", "unit": "m/h", "count": 2 }
}
```
