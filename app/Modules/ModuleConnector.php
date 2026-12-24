<?php

namespace App\Modules;

use App\Models\Module;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Steckbrief eines EduKSX-Moduls lesen (/.well-known/eduksx-module.json, Abschnitt «ui» nach KONZEPT-PLUGINS, Stufe 1).
 * Abgerufen wird nur diese eine Adresse, ohne Weiterleitung und mit engen Grenzen; in Produktion nur öffentliche
 * Adressen, ausser der Betrieb erlaubt das interne Netz (INTRANET_MODULES_PRIVATE_NETWORK).
 */
final class ModuleConnector
{
    public const PATH = '/.well-known/eduksx-module.json';

    private const MAX_BYTES = 256 * 1024;

    /** Adresse auf Schema, Host und Port kürzen; null = nicht erlaubt. */
    public static function normalize(string $url): ?string
    {
        $parts = parse_url(trim($url));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $schemes = config('intranet.modules_private_network') ? ['https', 'http'] : ['https'];
        if ($parts === false || ! in_array($scheme, $schemes, true) || preg_match('/^[a-z0-9.-]+$/', $host) !== 1 || isset($parts['user'])) {
            return null;
        }

        return "{$scheme}://{$host}".(isset($parts['port']) ? ":{$parts['port']}" : '');
    }

    /** Steckbrief holen und ins Modell übernehmen, ohne zu speichern. Bei einem Fehler bleibt das bisherige Menü; zurück kommt die Meldung. */
    public function probe(Module $module): ?string
    {
        $module->checked_at = now();
        try {
            $data = $this->fetch($module->base_url);
            if ($module->exists && $module->module_key !== $data['module']) {
                throw new ModuleUnavailable('Unter dieser Adresse antwortet jetzt ein anderes Modul.');
            }
            $ui = is_array($data['ui'] ?? null) ? $data['ui'] : [];
            $module->fill([
                'module_key' => $data['module'], 'name' => mb_substr($data['name'], 0, 80), 'module_version' => is_string($data['version'] ?? null) ? mb_substr($data['version'], 0, 40) : null,
                'menu' => $this->menu($module->base_url, $ui['menu'] ?? null, $data['name']), 'last_error' => null,
            ]);
        } catch (ModuleUnavailable $e) {
            $module->last_error = $e->getMessage();
        }

        return $module->last_error;
    }

    /** @return array{module: string, name: string, version?: mixed, ui?: mixed} */
    private function fetch(string $base): array
    {
        $options = ['allow_redirects' => false, 'stream' => true];
        $host = (string) parse_url($base, PHP_URL_HOST);
        if (! config('intranet.modules_private_network')) {
            $address = $this->publicAddress($host);
            // Adresse festhalten: Ein zweiter DNS-Abruf könnte sonst ins interne Netz zeigen
            $options['curl'] = [CURLOPT_RESOLVE => ["{$host}:".(parse_url($base, PHP_URL_PORT) ?? 443).":{$address}"]];
        } elseif (array_any($this->addresses($host), fn (string $a): bool => str_starts_with($a, '169.254.'))) {
            // Metadatendienste von Cloud-Anbietern sind nie ein Modul
            throw new ModuleUnavailable('Diese Adresse ist gesperrt.');
        }
        try {
            $response = Http::timeout(5)->connectTimeout(3)->accept('application/json')->withOptions($options)->get($base.self::PATH);
        } catch (ConnectionException) {
            throw new ModuleUnavailable('Das Modul antwortet nicht. Stimmt die Adresse?');
        }
        if ($response->status() !== 200) {
            throw new ModuleUnavailable("Unter dieser Adresse gibt es kein EduKSX-Modul (Antwort {$response->status()}).");
        }
        $body = '';
        $stream = $response->toPsrResponse()->getBody();
        try {
            while (! $stream->eof() && strlen($body) <= self::MAX_BYTES) {
                $body .= $stream->read(8192);
            }
        } catch (Throwable) {
            throw new ModuleUnavailable('Die Antwort des Moduls ist unvollständig.');
        }
        $data = strlen($body) > self::MAX_BYTES ? null : json_decode($body, true);
        if (! is_array($data) || ! is_string($data['module'] ?? null) || preg_match('/^[a-z][a-z0-9]{1,15}$/', $data['module']) !== 1 || ! is_string($data['name'] ?? null)) {
            throw new ModuleUnavailable('Der Steckbrief des Moduls ist unlesbar.');
        }

        return $data;
    }

    /** @return list<string> */
    private function addresses(string $host): array
    {
        return filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    }

    private function publicAddress(string $host): string
    {
        $addresses = $this->addresses($host);
        if ($addresses === []) {
            throw new ModuleUnavailable('Diese Adresse gibt es nicht.');
        }
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new ModuleUnavailable('Die Adresse liegt im internen Netz. Der Betrieb kann das mit INTRANET_MODULES_PRIVATE_NETWORK erlauben.');
            }
        }

        return $addresses[0];
    }

    /** @return list<array{title: string, url: string}> */
    private function menu(string $base, mixed $menu, string $name): array
    {
        $list = [];
        foreach (is_array($menu) ? array_slice($menu, 0, 10) : [] as $entry) {
            $url = is_array($entry) ? $this->own($base, $entry['url'] ?? null) : null;
            if ($url !== null && is_string($entry['title'] ?? null)) {
                $list[] = ['title' => mb_substr($entry['title'], 0, 60), 'url' => $url];
            }
        }

        return $list === [] ? [['title' => mb_substr($name, 0, 60), 'url' => $base.'/']] : $list;
    }

    /** Nur Adressen des Moduls selbst. */
    private function own(string $base, mixed $url): ?string
    {
        if (! is_string($url) || preg_match('/[\s<>"\\\\]/', $url) === 1) {
            return null;
        }

        return match (true) {
            str_starts_with($url, '/') && ! str_starts_with($url, '//') => $base.$url,
            str_starts_with($url, $base.'/') => $url,
            default => null,
        };
    }
}
