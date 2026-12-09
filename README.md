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

## Auteur
Andry Mahefa Razakaharitsimba