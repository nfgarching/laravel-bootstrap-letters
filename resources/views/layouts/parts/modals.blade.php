{{-- Über die ModalRegistry in jedes Layout eingebunden (LettergeneratorServiceProvider).
     Nicht auf der eigenständigen Seite nfletter.compose: dort ist die Seite selbst der Dialog. --}}
@auth
    @unless (request()->routeIs('nfletter.compose'))
        <livewire:nf-letter-composer />
    @endunless
@endauth
