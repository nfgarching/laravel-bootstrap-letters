{{-- Navbar: Brief erstellen (Modal nf-letter-composer) und Verwaltung der Vorlagen --}}
@auth
    <li class="nav-item dropdown d-none d-lg-inline">
        <button type="button" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Briefe">
            <i class="bi bi-file-earmark-richtext"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li>
                <button type="button" class="dropdown-item" onclick="Livewire.dispatch('nfletter-open', { options: {} })">
                    <i class="bi bi-file-earmark-plus"></i> Brief erstellen
                </button>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('nfletter.index') }}"><i class="bi bi-collection"></i> Vorlagen</a></li>
            <li><a class="dropdown-item" href="{{ route('nfletter.index', ['tab' => 'layouts']) }}"><i class="bi bi-layout-text-window"></i> Briefbögen</a></li>
            <li><a class="dropdown-item" href="{{ route('nfletter.index', ['tab' => 'letters']) }}"><i class="bi bi-clock-history"></i> Erzeugte Briefe</a></li>
        </ul>
    </li>
@endauth
