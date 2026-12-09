# WP WhatsApp Forms

Plugin WordPress qui envoie les soumissions de formulaire directement sur le WhatsApp de l'administrateur, via l'API WhatsApp Cloud de Meta.

## Fonctionnalités
- Envoi automatique d'un message WhatsApp à chaque soumission de formulaire
- Page de réglages dans l'administration (Phone Number ID, Access Token, numéro de l'administrateur)
- Champs sécurisés et assainis (`sanitize_text_field`, `esc_attr`)

## Prérequis
- WordPress 6.x et PHP 7.4 ou supérieur
- Un compte Meta for Developers avec l'API WhatsApp Cloud activée
- Un Phone Number ID et un Access Token (temporaire 24 h ou permanent via System User)

## Installation
1. Copie le dossier `wp-whatsapp-forms` dans `wp-content/plugins/`
2. Active le plugin dans l'administration WordPress
3. Renseigne les identifiants dans la page de réglages du plugin

## Sécurité
Les identifiants ne sont jamais écrits dans le code : ils sont saisis dans l'administration et stockés dans les options WordPress.
- Protection anti-spam : champ piège (honeypot) et limite de 5 envois par heure et par IP


## Limites connues
- L'envoi utilise un message texte : WhatsApp n'accepte ce type de message que dans la fenêtre de 24 h après la dernière réponse du destinataire. Hors de cette fenêtre, un modèle de message (template) approuvé par Meta est nécessaire. Son intégration est prévue.
- Pas encore de protection anti-spam (champ honeypot et limite par IP prévus).
- Projet de démonstration : à tester avec le numéro de test fourni par Meta avant toute utilisation en production.

## Auteur
Andry Mahefa Razakaharitsimba Devman