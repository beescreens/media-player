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
        'administrator' => 'Administrateur',
        'locale_switcher' => [
            'label' => 'Changer de langue',
            'options' => [
                'en' => 'Anglais',
                'fr' => 'Français',
            ],
        ],
        'theme_switcher' => [
            'label' => 'Changer de thème',
            'options' => [
                'light' => 'Clair',
                'dark' => 'Sombre',
                'system' => 'Système',
            ],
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
            'description' => 'Choisissez qui peut administrer l\'application.',
            'search' => 'Rechercher par nom ou e-mail',
            'not_admin' => 'Pas administrateur',
            'own_status' => 'Vous ne pouvez pas modifier votre propre statut d\'administrateur.',
            'admin_updated' => 'Statut d\'administrateur de :name mis à jour.',
            'table' => [
                'columns' => [
                    'name' => 'Nom',
                    'email' => 'E-mail',
                    'provider' => 'Se connecte avec',
                    'administrator' => 'Administrateur',
                ],
                'empty' => 'Aucun utilisateur trouvé.',
            ],
        ],
    ],
];
