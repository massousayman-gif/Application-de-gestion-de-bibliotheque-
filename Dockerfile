# ============================================================
# Bibliothèque EMSI — image unique : React (build) + Symfony 7.4
# Railway détecte ce Dockerfile et construit l'image tout seul.
# ============================================================

# --- Étape 1 : compiler le frontend React ---
FROM node:22-alpine AS frontend
WORKDIR /app/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
# vite.config.js écrit le build dans ../backend/public (même origine que l'API)
RUN npm run build

# --- Étape 2 : backend Symfony ---
# PHP 8.4 : requis par doctrine/orm 3.8, lcobucci/jwt 5.7 (voir composer.lock)
FROM php:8.4-cli

ENV COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app/backend

# Dépendances PHP (couche mise en cache tant que composer.* ne change pas).
# --no-scripts : bin/console n'existe pas encore à cette étape (copié juste après),
# cache:clear sera lancé au démarrage du conteneur (start.sh).
COPY backend/composer.json backend/composer.lock ./
COPY backend/.env ./
RUN composer install --no-interaction --prefer-dist --no-scripts

# Code applicatif
COPY backend/ ./

# Frontend construit à l'étape 1 (index.html, assets/, favicon…)
COPY --from=frontend /app/backend/public/ ./public/

# Script de démarrage : migrations + fixtures si base vide + clés JWT + serveur
COPY start.sh /app/start.sh

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    PORT=8000

EXPOSE 8000
CMD ["sh", "/app/start.sh"]
