<?php

namespace App\Privacy;

use App\Models\Announcement;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Mitteilung als PDF/A-3 mit eingebetteter Schrift; lädt nie etwas nach, weder aus dem Netz noch von der Platte. */
final class ArchivePdf
{
    public static function announcement(Announcement $announcement, string $groups, int $confirmations): string
    {
        $facts = [
            'Veröffentlicht' => $announcement->published_at?->format('d.m.Y H:i') ?? '',
            'Verfasser:in' => $announcement->author->name ?? 'nicht mehr erfasst',
            'Kategorie' => $announcement->category->name ?? 'keine',
            'Zielgruppe' => $groups,
        ];
        if ($announcement->needs_confirmation) {
            $facts['Weisung'] = "von {$confirmations} Personen bestätigt";
        }
        $rows = '';
        foreach ($facts as $label => $value) {
            $rows .= '<tr><th>'.e($label).'</th><td>'.e($value).'</td></tr>';
        }
        $body = Str::markdown($announcement->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
        $body = (string) preg_replace('/<img\b[^>]*>/i', '', $body);

        return self::render('<h1>'.e($announcement->title).'</h1><table class="facts">'.$rows.'</table>'.$body);
    }

    private static function render(string $content): string
    {
        $cache = storage_path('framework/cache/pdf');
        File::ensureDirectoryExists($cache);
        $pdf = new Dompdf(new Options([
            'isPdfAEnabled' => true, 'isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans', 'fontCache' => $cache, 'tempDir' => $cache, 'chroot' => [$cache], 'allowedProtocols' => [],
        ]));
        $pdf->loadHtml('<!DOCTYPE html><html lang="de-CH"><head><meta charset="utf-8"><style>'
            .'@page{margin:2.2cm}*{font-family:"DejaVu Sans",sans-serif}body{font-size:10pt;line-height:1.45}h1{font-size:16pt}h2{font-size:13pt}h3{font-size:11pt}'
            .'code,pre{font-family:"DejaVu Sans Mono",monospace}pre{white-space:pre-wrap}table{border-collapse:collapse;margin-bottom:12pt}th,td{border:1px solid #999;padding:3pt 6pt;text-align:left}'
            .'</style></head><body>'.$content.'</body></html>', 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }
}
