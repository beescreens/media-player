<?php

return [
    'common' => [
        'auth' => [
            'sign_in' => 'Se connecter',
            'sign_out' => 'Se déconnecter',
            'account_menu' => 'Menu du compte',
            'cancelled' => 'La connexion a été annulée.',
            'failed' => 'La connexion a échoué. Veuillez réessayer.',
        ],
        'roles' => [
            'manager' => 'Gestionnaire',
            'administrator' => 'Administrateur',
        ],
        'locale_switcher' => 'Changer de langue',
        'locales' => [
            'en' => 'Anglais',
            'fr' => 'Français',
        ],
        'theme_switcher' => 'Changer de thème',
        'themes' => [
            'light' => 'Clair',
            'dark' => 'Sombre',
            'system' => 'Système',
        ],
    ],
    'home' => [
        'title' => 'Accueil',
        'description' => 'Un lecteur multimédia construit avec Laravel, Livewire et Flux.',
        'introduction' => 'Cette page est construite avec Livewire et Flux.',
        'show_message' => 'Afficher le message',
        'hide_message' => 'Masquer le message',
        'message' => 'Livewire est opérationnel.',
    ],
    'login' => [
        'title' => 'Se connecter',
        'description' => 'Connectez-vous avec Switch edu-ID ou GitHub.',
        'introduction' => 'Choisissez comment vous connecter.',
        'with_eduid' => 'Se connecter avec Switch edu-ID',
        'with_github' => 'Se connecter avec GitHub',
    ],
    'admin' => [
        'users' => [
            'title' => 'Utilisateurs',
            'description' => 'Modifiez le rôle de chaque personne qui s\'est connectée.',
            'search' => 'Rechercher par nom ou e-mail',
            'no_role' => 'Aucun rôle',
            'own_role' => 'Vous ne pouvez pas modifier votre propre rôle.',
            'role_updated' => 'Rôle de :name mis à jour.',
            'table' => [
                'columns' => [
                    'name' => 'Nom',
                    'email' => 'E-mail',
                    'role' => 'Rôle',
                ],
                'empty' => 'Aucun utilisateur trouvé.',
            ],
        ],
    ],
];
