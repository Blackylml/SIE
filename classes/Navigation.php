<?php

class Navigation {
    public static function generateNav($currentPage = 'index') {
        $items = [
            'index' => ['label' => 'Equipos', 'url' => 'index.php'],
            'accesorios' => ['label' => 'Accesorios', 'url' => 'accesorios.php'],
            'scanner' => ['label' => 'Scanner QR', 'url' => 'scanner.php'],
            'procesar_pdfs' => ['label' => 'Procesar PDFs', 'url' => 'procesar_pdfs.php'],
            'reporte_mantenimientos' => ['label' => 'Reporte Mantenimientos', 'url' => 'reporte_mantenimientos.php'],
            'reporte_responsivas' => ['label' => 'Reporte Responsivas', 'url' => 'reporte_responsivas.php'],
        ];

        $html = '';

        foreach ($items as $key => $item) {
            $isActive = $currentPage === $key;
            $activeClass = $isActive ? 'text-primary border-b-2 border-primary' : 'text-gray-500 hover:text-primary hover:border-gray-300 border-b-2 border-transparent';

            $html .= '<a href="' . $item['url'] . '" class="' . $activeClass . ' px-1 pt-1 pb-4 text-sm font-medium transition duration-200">' . $item['label'] . '</a>';
        }

        return $html;
    }
}
?>
