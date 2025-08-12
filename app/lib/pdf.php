<?php
// app/lib/pdf.php
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Render PDF dari sebuah view PHP (layout) yang menghasilkan HTML.
 *
 * @param string $viewFile      path file PHP yang me-render HTML (mis. layouts/pdf.php)
 * @param array  $vars          variabel yang disediakan ke view (title, rows, content_view, filterLabels, dll)
 * @param string $paper         ukuran kertas (default A4)
 * @param string $orientation   portrait|landscape
 * @param string $filename      nama file pdf
 * @param bool   $download      true=force download, false=inline di browser
 */
function pdf_from_view(
    string $viewFile,
    array $vars = [],
    string $paper = 'A4',
    string $orientation = 'portrait',
    string $filename = 'document.pdf',
    bool $download = true
): void {
    extract($vars, EXTR_SKIP);

    // tangkap HTML dari view
    ob_start();
    include $viewFile; // contoh: pages/layouts/pdf.php (di dalamnya akan include $content_view)
    $html = ob_get_clean();

    // opsi dompdf
    $options = new Options();
    $options->set('isRemoteEnabled', true);         // izinkan load asset eksternal jika perlu
    $options->set('defaultFont', 'DejaVu Sans');    // font unicode
    // $options->setChroot(__DIR__ . '/../../');    // opsional: batasi akses file lokal

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper($paper, $orientation);
    $dompdf->render();

    // output
    if ($download) {
        $dompdf->stream($filename, ['Attachment' => 1]);
    } else {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="'.$filename.'"');
        echo $dompdf->output();
    }
    exit;
}
