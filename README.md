# SafeScan Maroc

Application React avec API Node.js et base PostgreSQL.

## Prérequis

- Git
- Node.js 22 ou plus récent et npm pour le démarrage normal
- Docker Desktop pour le démarrage avec conteneurs

## Cloner le projet

Dans PowerShell :

```powershell
git clone https://github.com/SamirEzzahir/safescan.git
cd safescan
```

Pour récupérer les dernières modifications plus tard :

```powershell
cd C:\Users\Samir\Desktop\safescan
git pull
```

Si vous avez modifié des fichiers localement, enregistrez ou mettez de côté vos changements avant `git pull`.

## Démarrage normal : React et API sur Windows, PostgreSQL dans Docker

Ouvrez Docker Desktop, puis exécutez dans le dossier du projet :

```powershell
docker compose up -d postgres
Copy-Item .env.example .env
npm ci
```

Le conteneur PostgreSQL initialise automatiquement les tables et quatre QR de démonstration lors de sa première création. Il écoute sur le port **5433** de Windows. Si `.env` existe déjà, ne refaites pas la copie ; vérifiez que son URL utilise `localhost:5433`.

Dans un premier terminal PowerShell :

```powershell
node --env-file=.env server/index.js
```

Dans un deuxième terminal PowerShell :

```powershell
npm run dev
```

Ouvrez l'adresse affichée par Vite, généralement **http://localhost:5173**. L'API écoute sur **http://localhost:3001**.

Pour arrêter la base :

```powershell
docker compose stop postgres
```

Si vous avez déjà PostgreSQL installé sur Windows, vous pouvez l'utiliser à la place du conteneur : créez la base `safescan_maroc`, exécutez `server/schema.sql`, puis adaptez `DATABASE_URL` dans `.env`.

## Démarrage entièrement avec Docker

Ouvrez Docker Desktop, puis lancez :

```powershell
docker compose up --build -d
```

Ouvrez **http://localhost:3001**. Le conteneur `app` sert le site React compilé et l'API ; le conteneur `postgres` fournit la base. Aucun `npm install` ni fichier `.env` n'est nécessaire pour ce mode.

Commandes utiles :

```powershell
docker compose ps
docker compose logs -f app
docker compose down
```

`docker compose down` arrête les conteneurs et conserve les données PostgreSQL. Pour démarrer après un arrêt : `docker compose up -d`.

## Remarques

Les QR de la planche sont des exemples scannables. Un index vert indique seulement que le contenu exact figure dans le registre de démonstration ; il ne garantit pas la sécurité d'un site externe. L'application enregistre le contenu scanné et l'index attribué dans PostgreSQL : évitez de scanner des données personnelles sensibles.

Le scanner en direct demande l'autorisation d'utiliser la caméra. Les navigateurs autorisent normalement la caméra sur `localhost` ou sur une adresse HTTPS. Si vous ouvrez l'application sur un téléphone via une adresse HTTP du réseau local, utilisez HTTPS ou le bouton « Choisir une photo ».
