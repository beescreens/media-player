<?php

return [
    'common' => [
        'cancel' => 'Annuler',
        'and' => 'et',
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
    'workspaces' => [
        'personal' => 'Espace de travail personnel',
        'personal_hint' => 'Réservé à vous',
        'admin_notice' => [
            'viewing' => 'Vous consultez cet espace de travail en tant qu\'administrateur du site.',
            'owned_by' => 'Il est géré par :owners.',
        ],
        'duplicate_name' => 'Vous êtes déjà membre d\'un espace de travail nommé :name. Vous pouvez tout de même utiliser ce nom.',
        'members_count' => ':count membre|:count membres',
        'roles' => [
            'owner' => 'Propriétaire',
            'member' => 'Membre',
        ],
        'switcher' => [
            'label' => 'Changer d\'espace de travail',
            'empty' => 'Aucun espace de travail',
            'all' => 'Tous les espaces de travail',
        ],
        'index' => [
            'title' => 'Espaces de travail',
            'search' => 'Rechercher un espace de travail',
            'empty' => 'Aucun espace de travail trouvé.',
            'description' => 'Les espaces de travail dont vous êtes membre.',
            'create' => [
                'heading' => 'Créer un espace de travail',
                'description' => 'Vous en serez propriétaire et pourrez inviter d\'autres personnes ensuite.',
                'name' => 'Nom',
                'submit' => 'Créer',
            ],
            'created' => 'Espace de travail :name créé.',
        ],
        'show' => [
            'settings' => 'Paramètres',
            'settings_with_requests' => 'Paramètres, :count demande d\'adhésion en attente|Paramètres, :count demandes d\'adhésion en attente',
            'empty' => 'Les ressources de cet espace de travail apparaîtront ici.',
        ],
        'settings' => [
            'title' => 'Paramètres',
            'heading' => 'Paramètres de l\'espace :name',
            'description' => 'Gérez l\'espace de travail et ses membres.',
            'general' => [
                'heading' => 'Général',
                'details' => 'Informations',
                'details_description' => 'La façon dont l\'espace de travail apparaît à ses membres.',
                'name' => 'Nom',
                'save' => 'Enregistrer',
                'renamed' => 'Espace de travail renommé.',
            ],
            'invitation' => [
                'heading' => 'Lien d\'invitation',
                'description' => 'Les personnes qui ouvrent ce lien peuvent demander à rejoindre l\'espace. Vous acceptez ou refusez chaque demande.',
                'disabled' => 'Le lien d\'invitation est désactivé.',
                'enable' => 'Activer le lien',
                'regenerate' => 'Générer un nouveau lien',
                'regenerate_confirm' => [
                    'heading' => 'Générer un nouveau lien ?',
                    'text' => 'Le lien actuel cessera de fonctionner : les personnes qui l\'ont ne pourront plus demander à rejoindre l\'espace.',
                ],
                'disable' => 'Désactiver le lien',
                'enabled' => 'Lien d\'invitation activé. Tout lien précédent ne fonctionne plus.',
                'disabled_toast' => 'Lien d\'invitation désactivé.',
            ],
            'requests' => [
                'heading' => 'Demandes d\'adhésion',
                'approve' => 'Accepter',
                'reject' => 'Refuser',
                'approved' => ':name a rejoint l\'espace de travail.',
                'rejected' => 'Demande de :name refusée.',
            ],
            'members' => [
                'heading' => 'Membres',
                'role' => 'Rôle',
                'remove' => 'Retirer',
                'remove_confirm' => [
                    'heading' => 'Retirer :name ?',
                    'text' => 'Cette personne perdra l\'accès à cet espace de travail et aura besoin d\'une nouvelle invitation pour revenir.',
                ],
                'removed' => ':name a été retiré de l\'espace de travail.',
                'role_updated' => 'Rôle de :name mis à jour.',
                'last_owner' => 'Le dernier propriétaire ne peut pas être retiré ni devenir membre.',
                'table' => [
                    'columns' => [
                        'name' => 'Nom',
                        'role' => 'Rôle',
                        'actions' => 'Actions',
                    ],
                ],
            ],
            'danger' => [
                'heading' => 'Zone de danger',
                'leave' => 'Quitter l\'espace de travail',
                'leave_confirm' => [
                    'heading' => 'Quitter :name ?',
                    'text' => 'Il vous faudra une nouvelle invitation pour revenir.',
                ],
                'leave_description' => 'Vous n\'aurez plus accès à cet espace de travail.',
                'left' => 'Vous avez quitté :name.',
                'last_owner' => 'Nommez un autre membre propriétaire avant de partir.',
                'delete' => 'Supprimer l\'espace de travail',
                'delete_confirm' => [
                    'heading' => 'Supprimer :name ?',
                    'text' => 'Tout son contenu sera supprimé pour tous ses membres. Cette action est irréversible.',
                ],
                'delete_description' => 'Supprime l\'espace de travail et tout son contenu pour tous ses membres. Cette action est irréversible.',
                'deleted' => 'Espace de travail :name supprimé.',
            ],
        ],
        'join' => [
            'title' => 'Rejoindre :name',
            'invitation' => 'Demandez à rejoindre cet espace de travail. Un propriétaire examinera votre demande.',
            'invitation_with_owners' => 'Demandez à rejoindre cet espace de travail, géré par :owners. Un propriétaire examinera votre demande.',
            'request' => 'Demander à rejoindre',
            'requested' => 'Demande envoyée. Un propriétaire va l\'examiner.',
            'pending' => 'Votre demande pour rejoindre cet espace de travail attend l\'approbation d\'un propriétaire.',
            'already_member' => 'Vous êtes déjà membre de cet espace de travail.',
            'open' => 'Ouvrir l\'espace de travail',
        ],
    ],
    'admin' => [
        'title' => 'Administration',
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
        'workspaces' => [
            'title' => 'Espaces de travail',
            'description' => 'Tous les espaces de travail de l\'application.',
            'search' => 'Rechercher par nom ou membre',
            'personal_of' => 'Espace de travail personnel de :name',
            'table' => [
                'columns' => [
                    'name' => 'Nom',
                    'members' => 'Membres',
                    'created' => 'Créé le',
                ],
                'empty' => 'Aucun espace de travail trouvé.',
            ],
        ],
    ],
];
