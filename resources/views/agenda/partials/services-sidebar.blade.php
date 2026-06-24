{{-- Sidebar sinistra: elenco prestazioni selezionabili. --}}
<aside class="services-sidebar" id="services-sidebar">
    {{-- Su mobile il titolo funge da toggle per aprire/chiudere la tendina. --}}
    <h2 class="sidebar-title" id="sidebar-title" role="button" tabindex="0"
        aria-controls="services-list" aria-expanded="true">Prestazioni</h2>

    <p class="sidebar-hint">Seleziona una prestazione, poi clicca uno slot libero.</p>

    <div class="services-list" id="services-list" role="listbox" aria-label="Prestazioni">
        @foreach ($services as $service)
            {{--
                Ogni prestazione è un bottone "card". Il colore identificativo
                è applicato via CSS custom property (--svc-color).
            --}}
            <button type="button"
                    class="service-card"
                    role="option"
                    aria-selected="false"
                    data-service-id="{{ $service->id }}"
                    data-duration="{{ $service->duration_minutes }}"
                    data-color="{{ $service->color }}"
                    style="--svc-color: {{ $service->color }};">
                <span class="service-color-dot" aria-hidden="true"></span>
                <span class="service-info">
                    <span class="service-name">{{ $service->name }}</span>
                    <span class="service-duration">{{ $service->duration_minutes }} min</span>
                </span>
                <span class="service-check" aria-hidden="true">✓</span>
            </button>
        @endforeach
    </div>
</aside>
