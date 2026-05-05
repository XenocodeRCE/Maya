# Maya

Application web pour enseignants permettant de gérer des **évaluations orales enregistrées**, avec transcription automatique et analyse par IA.

---

## Fonctionnalités

- **Devoirs & corrections** — créez des devoirs, distribuez-les via QR code, recevez les enregistrements audio des élèves et générez des corrections assistées par IA.
- **Groupes & élèves** — gérez vos classes et suivez la progression individuelle de chaque élève.
- **Tableau de bord** — synthèses par période (trimestre/semestre), statistiques par groupe et par élève.
- **Bulletins** — générez des bulletins de compétences pour un groupe sur une période donnée.
- **Fiches de remédiation (Folios)** — créez et partagez des fiches pédagogiques accessibles via lien direct.
- **IA configurable** — transcription via OpenAI Whisper (API ou local avec `faster-whisper`) et analyse LLM via Mistral, OpenAI ou Ollama.

---
## Images
![](https://i.imgur.com/430nfit.png)
![](https://i.imgur.com/CiWCK40.png)
![](https://i.imgur.com/lbv5ibu.png)
![](https://i.imgur.com/aSeJXMV.png)
---

## Maya vs Logbook

| Fonctionnalité | Maya | [Logbook](https://www.logbook.education/) |
|----------------|:----:|:---------:|
| Corrections orales enregistrées par l'enseignant | ✅ | ✅ |
| Enregistrement audio par l'élève (devoirs oraux) | ✅ | ❌ |
| Distribution par QR code | ✅ | ✅ |
| Transcription automatique (Whisper) | ✅ | ✅ |
| Analyse & notation assistée par IA | ✅ | ✅ |
| Tableau de bord par élève et par classe | ✅ | ✅ |
| Génération d'appréciations de bulletins | ✅ | ✅ |
| Fiches de remédiation partageables (Folios) | ✅ | ❌ |
| Suivi des écoutes (nombre, progression) | ✅ | ✅ |
| Alertes décrochage | ❌ | ✅ |
| Choix du fournisseur LLM (Mistral / OpenAI / Ollama) | ✅ | ❌ |
| Transcription locale (faster-whisper, sans cloud) | ✅ | ❌ |
| Auto-hébergeable | ✅ | ❌ |
| Open source | ✅ | ❌ |
| Conforme RGPD (données sur votre serveur) | ✅ | ✅ |
| Tarification | Gratuit | Gratuit (limité) / 4,99 €/mois |

---

## Stack technique

| Composant | Technologie |
|-----------|-------------|
| Backend | PHP 8.2 (architecture MVC maison) |
| Base de données | SQLite |
| Serveur web | Nginx + PHP-FPM |
| Processus | Supervisor |
| Conversion audio | FFmpeg |
| Transcription | OpenAI Whisper API / `faster-whisper` (local) |
| LLM | Mistral API / OpenAI API / Ollama |
| Déploiement | Docker |

---

## Démarrage rapide (Docker)

### 1. Cloner le dépôt

```bash
git clone https://github.com/XenocodeRCE/maya.git
cd maya
```

### 2. Configurer l'environnement

```bash
cp .env.example .env
```

Éditez `.env` et renseignez au minimum :

```dotenv
APP_URL=http://localhost
APP_SECRET=une-clé-secrète-longue-et-aléatoire

# Transcription (choisissez l'un des deux)
WHISPER_PROVIDER=whisper_api        # ou whisper_local
WHISPER_API_KEY=sk-...              # si whisper_api

# LLM (choisissez l'un des trois)
LLM_PROVIDER=mistral_api            # ou openai_api | ollama
MISTRAL_API_KEY=...                 # si mistral_api
OPENAI_API_KEY=...                  # si openai_api
OLLAMA_URL=http://localhost:11434/api/chat  # si ollama
```

### 3. Lancer l'application

```bash
docker compose up -d
```

L'application est disponible sur **http://localhost**.

---

## Installation sans Docker

### Prérequis

- PHP 8.2+ avec les extensions `pdo`, `pdo_sqlite`
- SQLite 3
- FFmpeg
- (Optionnel) Python 3 + `faster-whisper` pour la transcription locale

### Installation

```bash
# Installer les dépendances et appliquer les migrations
php migrate.php

# Lancer le serveur de développement
php -S localhost:8000 -t public/
```

Configurez votre serveur web pour pointer la racine vers `public/` et rediriger toutes les requêtes vers `public/index.php`.

---

## Variables d'environnement

| Variable | Défaut | Description |
|----------|--------|-------------|
| `APP_NAME` | `Maya` | Nom de l'application |
| `APP_URL` | `http://localhost:8000` | URL publique |
| `APP_ENV` | `production` | Environnement (`production` / `development`) |
| `APP_SECRET` | — | Clé secrète de session (à changer !) |
| `DB_PATH` | `data/maya.sqlite` | Chemin vers la base SQLite |
| `UPLOAD_PATH` | `public/uploads` | Répertoire des fichiers audio |
| `MAX_UPLOAD_SIZE_MB` | `50` | Taille maximale d'upload (Mo) |
| `WHISPER_PROVIDER` | `whisper_api` | `whisper_api` ou `whisper_local` |
| `WHISPER_API_KEY` | — | Clé API OpenAI (Whisper) |
| `WHISPER_MODEL` | `whisper-1` | Modèle Whisper API |
| `WHISPER_LOCAL_CMD` | `faster-whisper` | Commande Whisper local |
| `WHISPER_LOCAL_MODEL` | `small` | Modèle Whisper local |
| `WHISPER_LOCAL_LANG` | `fr` | Langue de transcription locale |
| `LLM_PROVIDER` | `mistral_api` | `mistral_api`, `openai_api` ou `ollama` |
| `MISTRAL_API_KEY` | — | Clé API Mistral |
| `MISTRAL_MODEL` | `mistral-small-latest` | Modèle Mistral |
| `OPENAI_API_KEY` | — | Clé API OpenAI (LLM) |
| `OPENAI_MODEL` | `gpt-4o-mini` | Modèle OpenAI |
| `OLLAMA_URL` | `http://localhost:11434/api/chat` | URL Ollama |
| `OLLAMA_MODEL` | `mistral` | Modèle Ollama |
| `FFMPEG_CMD` | `ffmpeg` | Chemin vers FFmpeg |
| `SESSION_LIFETIME_HOURS` | `8` | Durée de vie des sessions (heures) |

---

## Structure du projet

```
├── config/         Configuration PHP (chargement .env, constantes)
├── data/           Base de données SQLite (persistante)
├── docker/         Fichiers de configuration Nginx et Supervisor
├── migrations/     Scripts SQL de migration
├── public/         Racine web (index.php, assets, uploads)
├── src/
│   ├── controllers/    Contrôleurs MVC
│   ├── services/       Services métier (IA, dashboard, folios…)
│   ├── views/          Templates PHP
│   ├── Auth.php        Authentification & autorisation
│   ├── Database.php    Couche d'accès SQLite
│   └── Router.php      Routeur HTTP
└── workers/        Worker de traitement des jobs en arrière-plan
```

---

## Migrations

Les migrations SQL se trouvent dans `migrations/`. Pour les appliquer :

```bash
php migrate.php
```

> Le `Dockerfile` exécute automatiquement `migrate.php` au build.

---

## Licence

Voir [LICENSE](LICENSE).
