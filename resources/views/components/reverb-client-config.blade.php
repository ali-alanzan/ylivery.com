@if (config('broadcasting.default') === 'reverb')
    @php
        /** @var array<string, mixed> $settings */
        $settings = config('broadcasting.connections.reverb', []);
        /** @var array<string, mixed> $client */
        $client = is_array($settings['client'] ?? null) ? $settings['client'] : [];
        $key = $settings['key'] ?? null;
        $host = $client['host'] ?? null;
        $port = isset($client['port']) ? (int) $client['port'] : null;
        $scheme = isset($client['scheme']) && is_string($client['scheme']) ? $client['scheme'] : 'https';
        $reverbClientPayload = null;
        if (is_string($key) && $key !== '' && is_string($host) && $host !== '' && $port !== null) {
            $reverbClientPayload = [
                'key' => $key,
                'wsHost' => $host,
                'wsPort' => $port,
                'wssPort' => $port,
                'scheme' => $scheme,
            ];
        }
    @endphp
    @if ($reverbClientPayload !== null)
        <script>
            window.__reverbClient = @json($reverbClientPayload);
        </script>
    @endif
@endif
