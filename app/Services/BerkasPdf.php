<?php

namespace App\Services;

use App\Models\Spp;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class BerkasPdf
{
    /**
     * Menggabungkan berkas Akad dan SPP menjadi satu PDF dengan urutan akad > spp.
     *
     * @return string PDF binary
     */
    public function generate(Spp $spp): string
    {
        $sources = [
            app(AkadPdf::class)->generate($spp),
            app(SppPdf::class)->generate($spp),
        ];

        // Unit pt agar ukuran halaman hasil sama persis dengan PDF sumber dari dompdf.
        $pdf = new Fpdi('P', 'pt', 'A4');

        foreach ($sources as $source) {
            $pageCount = $pdf->setSourceFile(StreamReader::createByString($source));

            for ($page = 1; $page <= $pageCount; $page++) {
                $templateId = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($templateId);

                if (! is_array($size)) {
                    $size = ['orientation' => 'P', 'width' => 595.28, 'height' => 841.89];
                }

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($templateId);
            }
        }

        return $pdf->Output('S');
    }
}
