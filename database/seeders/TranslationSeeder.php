<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TagTypeEnum;
use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TranslationSeeder extends Seeder
{
    private array $sampleKeys = [
        'auth.login', 'auth.logout', 'auth.register', 'auth.forgot_password',
        'auth.reset_password', 'auth.email', 'auth.password', 'auth.remember_me',
        'nav.home', 'nav.about', 'nav.contact', 'nav.services', 'nav.pricing',
        'nav.blog', 'nav.faq', 'nav.terms', 'nav.privacy', 'nav.dashboard',
        'errors.required', 'errors.invalid', 'errors.not_found', 'errors.unauthorized',
        'errors.server_error', 'errors.validation_failed', 'errors.email_invalid',
        'buttons.save', 'buttons.cancel', 'buttons.delete', 'buttons.edit',
        'buttons.create', 'buttons.update', 'buttons.search', 'buttons.filter',
        'labels.name', 'labels.email', 'labels.phone', 'labels.address',
        'labels.city', 'labels.country', 'labels.status', 'labels.created_at',
    ];

    private array $locales = [
        ['name' => 'English', 'code' => 'en'],
        ['name' => 'French', 'code' => 'fr'],
        ['name' => 'Spanish', 'code' => 'es'],
    ];

    private array $sampleContent = [
        'en' => [
            'auth.login' => 'Login', 'auth.logout' => 'Logout', 'auth.register' => 'Register',
            'auth.forgot_password' => 'Forgot Password', 'auth.reset_password' => 'Reset Password',
            'auth.email' => 'Email', 'auth.password' => 'Password', 'auth.remember_me' => 'Remember Me',
            'nav.home' => 'Home', 'nav.about' => 'About', 'nav.contact' => 'Contact',
            'nav.services' => 'Services', 'nav.pricing' => 'Pricing', 'nav.blog' => 'Blog',
            'nav.faq' => 'FAQ', 'nav.terms' => 'Terms', 'nav.privacy' => 'Privacy',
            'nav.dashboard' => 'Dashboard', 'errors.required' => 'This field is required',
            'errors.invalid' => 'Invalid value', 'errors.not_found' => 'Not found',
            'errors.unauthorized' => 'Unauthorized', 'errors.server_error' => 'Server error',
            'errors.validation_failed' => 'Validation failed', 'errors.email_invalid' => 'Invalid email',
            'buttons.save' => 'Save', 'buttons.cancel' => 'Cancel', 'buttons.delete' => 'Delete',
            'buttons.edit' => 'Edit', 'buttons.create' => 'Create', 'buttons.update' => 'Update',
            'buttons.search' => 'Search', 'buttons.filter' => 'Filter', 'labels.name' => 'Name',
            'labels.email' => 'Email', 'labels.phone' => 'Phone', 'labels.address' => 'Address',
            'labels.city' => 'City', 'labels.country' => 'Country', 'labels.status' => 'Status',
            'labels.created_at' => 'Created At',
        ],
        'fr' => [
            'auth.login' => 'Connexion', 'auth.logout' => 'Déconnexion', 'auth.register' => "S'inscrire",
            'auth.forgot_password' => 'Mot de passe oublié', 'auth.reset_password' => 'Réinitialiser le mot de passe',
            'auth.email' => 'E-mail', 'auth.password' => 'Mot de passe', 'auth.remember_me' => 'Se souvenir de moi',
            'nav.home' => 'Accueil', 'nav.about' => 'À propos', 'nav.contact' => 'Contact',
            'nav.services' => 'Services', 'nav.pricing' => 'Tarifs', 'nav.blog' => 'Blog',
            'nav.faq' => 'FAQ', 'nav.terms' => 'Conditions', 'nav.privacy' => 'Confidentialité',
            'nav.dashboard' => 'Tableau de bord', 'errors.required' => 'Ce champ est obligatoire',
            'errors.invalid' => 'Valeur invalide', 'errors.not_found' => 'Non trouvé',
            'errors.unauthorized' => 'Non autorisé', 'errors.server_error' => 'Erreur serveur',
            'errors.validation_failed' => 'Validation échouée', 'errors.email_invalid' => 'E-mail invalide',
            'buttons.save' => 'Enregistrer', 'buttons.cancel' => 'Annuler', 'buttons.delete' => 'Supprimer',
            'buttons.edit' => 'Modifier', 'buttons.create' => 'Créer', 'buttons.update' => 'Mettre à jour',
            'buttons.search' => 'Rechercher', 'buttons.filter' => 'Filtrer', 'labels.name' => 'Nom',
            'labels.email' => 'E-mail', 'labels.phone' => 'Téléphone', 'labels.address' => 'Adresse',
            'labels.city' => 'Ville', 'labels.country' => 'Pays', 'labels.status' => 'Statut',
            'labels.created_at' => 'Créé le',
        ],
        'es' => [
            'auth.login' => 'Iniciar sesión', 'auth.logout' => 'Cerrar sesión', 'auth.register' => 'Registrarse',
            'auth.forgot_password' => 'Olvidé mi contraseña', 'auth.reset_password' => 'Restablecer contraseña',
            'auth.email' => 'Correo electrónico', 'auth.password' => 'Contraseña', 'auth.remember_me' => 'Recuérdame',
            'nav.home' => 'Inicio', 'nav.about' => 'Acerca de', 'nav.contact' => 'Contacto',
            'nav.services' => 'Servicios', 'nav.pricing' => 'Precios', 'nav.blog' => 'Blog',
            'nav.faq' => 'Preguntas frecuentes', 'nav.terms' => 'Términos', 'nav.privacy' => 'Privacidad',
            'nav.dashboard' => 'Panel', 'errors.required' => 'Este campo es obligatorio',
            'errors.invalid' => 'Valor inválido', 'errors.not_found' => 'No encontrado',
            'errors.unauthorized' => 'No autorizado', 'errors.server_error' => 'Error del servidor',
            'errors.validation_failed' => 'Validación fallida', 'errors.email_invalid' => 'Correo inválido',
            'buttons.save' => 'Guardar', 'buttons.cancel' => 'Cancelar', 'buttons.delete' => 'Eliminar',
            'buttons.edit' => 'Editar', 'buttons.create' => 'Crear', 'buttons.update' => 'Actualizar',
            'buttons.search' => 'Buscar', 'buttons.filter' => 'Filtrar', 'labels.name' => 'Nombre',
            'labels.email' => 'Correo electrónico', 'labels.phone' => 'Teléfono', 'labels.address' => 'Dirección',
            'labels.city' => 'Ciudad', 'labels.country' => 'País', 'labels.status' => 'Estado',
            'labels.created_at' => 'Creado el',
        ],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $localeModels = [];
            foreach ($this->locales as $localeData) {
                $localeModels[$localeData['code']] = Locale::firstOrCreate(
                    ['code' => $localeData['code']],
                    ['name' => $localeData['name'], 'is_active' => true]
                );
            }

            $groupModels = [];
            foreach ($this->sampleKeys as $key) {
                $prefix = explode('.', $key)[0];
                $tag = match ($prefix) {
                    'nav', 'labels' => TagTypeEnum::WEB,
                    'buttons', 'errors' => TagTypeEnum::MOBILE,
                    default => TagTypeEnum::DESKTOP,
                };

                $groupModels[$key] = TranslationGroup::firstOrCreate(
                    ['keys' => $key],
                    ['tag' => $tag, 'is_active' => true]
                );
            }

            foreach ($localeModels as $code => $locale) {
                foreach ($groupModels as $key => $group) {
                    $content = $this->sampleContent[$code][$key] ?? $key;
                    Translation::firstOrCreate(
                        ['locale_id' => $locale->id, 'translation_group_id' => $group->id],
                        ['tag' => $group->tag, 'content' => $content, 'is_active' => true]
                    );
                }
            }
        });

        $this->command->info('Seeded '.count($this->locales).' locales, '.count($this->sampleKeys).' groups, '.(count($this->locales) * count($this->sampleKeys)).' translations.');
    }
}
