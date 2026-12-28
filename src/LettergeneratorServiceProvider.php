<?php

namespace Nfgarching\Lettergenerator;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Nfgarching\Core\Modals\ModalRegistry;
use Nfgarching\Core\Navigation\NavbarNavigation;
use Nfgarching\Core\Navigation\SidebarNavigation;
use Nfgarching\Lettergenerator\Console\CheckCommand;
use Nfgarching\Lettergenerator\Console\InstallCommand;
use Nfgarching\Lettergenerator\Livewire\LetterComposer;
use Nfgarching\Lettergenerator\Livewire\LayoutEditor;
use Nfgarching\Lettergenerator\Livewire\Library;
use Nfgarching\Lettergenerator\Livewire\TemplateEditor;
use Nfgarching\Lettergenerator\Pdf\Gotenberg;
use Nfgarching\Lettergenerator\Rendering\DataResolver;
use Nfgarching\Lettergenerator\Rendering\DocxRenderer;
use Nfgarching\Lettergenerator\Rendering\HtmlRenderer;

class LettergeneratorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/letter.php', 'nfletter');

        $this->app->scoped(DataResolver::class);
        $this->app->singleton(HtmlRenderer::class);
        $this->app->singleton(DocxRenderer::class);
        $this->app->scoped(LetterManager::class);
        $this->app->bind(Gotenberg::class, fn () => Gotenberg::fromConfig());
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'nfletter');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        Livewire::component('nf-letters', Library::class);
        Livewire::component('nf-letter-layout', LayoutEditor::class);
        Livewire::component('nf-letter-template', TemplateEditor::class);
        Livewire::component('nf-letter-composer', LetterComposer::class);

        // Navbar-Eintrag und Modal nur, wenn das core-Package die Registries bereitstellt
        if (class_exists(NavbarNavigation::class)) {
            $this->app->make(ModalRegistry::class)->modal('nfletter::layouts.parts.modals', order: 84);
            $this->app->make(NavbarNavigation::class)->item('nfletter::layouts.parts.navbar', order: 71);
            $this->app->make(SidebarNavigation::class)->section(
                'nfletter::layouts.parts.sidebar', order: 71);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class, CheckCommand::class]);

            $this->publishes([
                __DIR__.'/../config/letter.php' => config_path('nfletter.php'),
            ], 'nfletter-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/nfletter'),
            ], 'nfletter-views');

            $this->publishes([
                __DIR__.'/../stubs/AkteDataProvider.php' => app_path('Letters/AkteDataProvider.php'),
            ], 'nfletter-stubs');
        }
    }
}
