{{-- Abschnitt der Seitenleiste (SidebarNavigation, DocumentsServiceProvider):
     Verwaltung der Vorlagen und Dokument erstellen (Modal nf-document-composer) --}}

@auth
    <li class="btn-group nav-item w-100">
        <x-nav.link :href="route('nfdocuments.index')" :active="request()->routeIs('nfdocuments.*')">
            <i class="bi bi-file-earmark-richtext"></i> &nbsp {{ __('Dokumente') }}
        </x-nav.link>
        <a class="nav-link dropdown-toggle ms-auto" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"
            aria-label="Menü Dokumente"></a>
        <ul class="dropdown-menu dropdown-menu-end">

            <li class="dropdown-item">
                <button type="button" class="btn btn-link nav-link"
                    onclick="Livewire.dispatch('nfdocuments-open', { options: {} })">
                    <i class="bi bi-file-earmark-plus"></i> {{ __('Dokument erstellen') }}
                </button>
            </li>

            <li class="dropdown-item">
                <x-nav.link :href="route('nfdocuments.index')">
                    <i class="bi bi-collection"></i> {{ __('Vorlagen') }}
                </x-nav.link>
            </li>

            <li class="dropdown-item">
                <x-nav.link :href="route('nfdocuments.index', ['tab' => 'layouts'])">
                    <i class="bi bi-layout-text-window"></i> {{ __('Briefbögen') }}
                </x-nav.link>
            </li>

            <li class="dropdown-item">
                <x-nav.link :href="route('nfdocuments.index', ['tab' => 'documents'])">
                    <i class="bi bi-clock-history"></i> {{ __('Erzeugte Dokumente') }}
                </x-nav.link>
            </li>

        </ul>
    </li>
@endauth
