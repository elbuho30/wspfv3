<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Notifications\Notification;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Smalot\PdfParser\Parser;
use Zxing\QrReader;
use OpenAI\Laravel\Facades\OpenAI;
use App\Models\Factura;
use App\Models\DetalleFactura;
use App\Models\Provedores;
use App\Models\Cliente;
use App\Models\Concepto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class LectorPdf extends Page implements HasForms
{
    use InteractsWithForms;
    use HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.pages.lector-pdf';

    protected static ?string $navigationLabel = 'Escáner de Facturas';

    protected static ?string $title = 'Escáner de Facturas Electrónicas';

    protected static ?string $navigationGroup = 'Herramientas';

    protected static ?int $navigationSort = 100;

    public ?array $data = [];

    public ?string $pdfContent = null;

    public ?string $fileName = null;

    public ?int $pageCount = null;

    public bool $isProcessing = false;

    public array $qrCodes = [];

    public ?string $qrDebug = null;

    public ?array $datosFactura = null;

    public ?string $qrScannedData = null;

    public ?array $qrParsedData = null;

    public ?array $productosIA = null;

    public bool $isProcessingAI = false;

    public ?string $aiError = null;

    public bool $isSaving = false;

    public bool $facturaGuardada = false;

    public ?int $facturaId = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Subir Archivo PDF')
                    ->description('Sube un archivo PDF para extraer su contenido de texto')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->schema([
                        FileUpload::make('pdf_file')
                            ->label('Archivo PDF')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240) // 10MB máximo
                            ->directory('temp-pdfs')
                            ->visibility('private')
                            ->downloadable()
                            ->openable()
                            ->previewable(false)
                            ->afterStateUpdated(function ($state) {
                                if ($state) {
                                    $this->processPdf($state);
                                } else {
                                    $this->resetContent();
                                }
                            })
                            ->live()
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
            ])
            ->statePath('data');
    }

    public function processPdf($file): void
    {
        $this->isProcessing = true;

        try {
            // Obtener la ruta del archivo
            if ($file instanceof TemporaryUploadedFile) {
                $path = $file->getRealPath();
                $this->fileName = $file->getClientOriginalName();
            } else {
                // Si es un string (path almacenado)
                $path = storage_path('app/public/' . $file);
                $this->fileName = basename($file);
            }

            // Parsear el PDF
            $parser = new Parser();
            $pdf = $parser->parseFile($path);

            // Obtener información del PDF
            $pages = $pdf->getPages();
            $this->pageCount = count($pages);

            // Extraer texto completo del PDF
            $textoCompleto = $pdf->getText();
            
            // Limpiar el texto
            $textoCompleto = preg_replace('/[^\S\n]+/', ' ', $textoCompleto);
            
            // Guardar contenido original
            $this->pdfContent = $textoCompleto;

            if (empty($this->pdfContent)) {
                $this->pdfContent = '⚠️ El PDF no contiene texto extraíble. Puede ser un PDF escaneado o basado en imágenes.';
            }

            // Extraer datos estructurados de la factura
            $this->datosFactura = $this->extraerDatosFactura($textoCompleto);

            // Intentar extraer y leer el código QR del PDF
            $qrLeido = $this->extraerYLeerQrDelPdf($pdf, $path);
            
            if ($qrLeido) {
                $this->qrScannedData = $qrLeido;
                $this->qrParsedData = $this->parsearContenidoQr($qrLeido);
                $qrMsg = " y se leyó el código QR";
            } else {
                $qrMsg = "";
            }

            // Extraer automáticamente con IA
            $this->extraerProductosConIA();

        } catch (\Exception $e) {
            $this->pdfContent = null;
            $this->fileName = null;
            $this->pageCount = null;

            Notification::make()
                ->title('Error al procesar el PDF')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        $this->isProcessing = false;
    }

    /**
     * Extrae datos estructurados de una factura electrónica colombiana
     */
    private function extraerDatosFactura(string $texto): array
    {
        $datos = [
            'emisor' => [],
            'cliente' => [],
            'factura' => [],
            'productos' => [],
            'totales' => [],
            'cufe' => null,
            'url_validacion' => null,
        ];

        // Limpiar texto
        $texto = preg_replace('/\s+/', ' ', $texto);
        $textoOriginal = $texto;
        $textoUpper = strtoupper($texto);

        // === DATOS DEL EMISOR ===
        // Buscar nombre de empresa (generalmente S.A.S, S.A., LTDA)
        if (preg_match('/([A-ZÁÉÍÓÚÑ][A-ZÁÉÍÓÚÑ\s\.\-]+(?:S\.?A\.?S\.?|S\.?A\.?|LTDA\.?|E\.?U\.?))/i', $textoOriginal, $m)) {
            $datos['emisor']['nombre'] = trim($m[1]);
        }

        // NIT del emisor (el primero que aparece)
        if (preg_match('/NIT[:\s]*(\d{3}\.?\d{3}\.?\d{3}[\-\s]?\d)/i', $textoOriginal, $m)) {
            $datos['emisor']['nit'] = trim($m[1]);
        }

        // Régimen
        if (preg_match('/R[ée]gimen[:\s]*([^\.]+)/i', $textoOriginal, $m)) {
            $datos['emisor']['regimen'] = trim($m[1]);
        }

        // Email del emisor
        if (preg_match('/Email[:\.\s]*([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/i', $textoOriginal, $m)) {
            $datos['emisor']['email'] = trim($m[1]);
        }

        // Teléfono
        if (preg_match('/Tel[éeó]?fono?[:\.\s]*(\d[\d\s\-\.]+\d)/i', $textoOriginal, $m)) {
            $datos['emisor']['telefono'] = trim($m[1]);
        }

        // === DATOS DE LA FACTURA ===
        // Número de factura
        if (preg_match('/FACTURA[^:]*:\s*([A-Z]{2,4}\d+)/i', $textoOriginal, $m)) {
            $datos['factura']['numero'] = trim($m[1]);
        } elseif (preg_match('/([A-Z]{2,4}\d{4,})/i', $textoOriginal, $m)) {
            $datos['factura']['numero'] = trim($m[1]);
        }

        // Fecha de emisión
        if (preg_match('/FECHA\s*(?:DE\s*)?EMISI[ÓO]N[^0-9]*(\d{1,2}[\s\/\-]\d{1,2}[\s\/\-]\d{2,4})/i', $textoOriginal, $m)) {
            $datos['factura']['fecha_emision'] = trim($m[1]);
        } elseif (preg_match('/(\d{2}\/\d{2}\/\d{4})/i', $textoOriginal, $m)) {
            $datos['factura']['fecha_emision'] = trim($m[1]);
        }

        // Fecha de vencimiento
        if (preg_match('/FECHA\s*(?:DE\s*)?VENCIMIENTO[^0-9]*(\d{1,2}[\s\/\-]\d{1,2}[\s\/\-]\d{2,4})/i', $textoOriginal, $m)) {
            $datos['factura']['fecha_vencimiento'] = trim($m[1]);
        }

        // Forma de pago
        if (preg_match('/Forma\s*de\s*Pago[:\s]*([^\n]+)/i', $textoOriginal, $m)) {
            $datos['factura']['forma_pago'] = trim($m[1]);
        }

        // Moneda
        if (preg_match('/MONEDA[:\s]*([A-Z]{3})/i', $textoOriginal, $m)) {
            $datos['factura']['moneda'] = trim($m[1]);
        }

        // === DATOS DEL CLIENTE ===
        // Buscar después de "Nombre o Razón Social" o "Cliente"
        if (preg_match('/(?:Nombre\s*o\s*Raz[óo]n\s*Social|Cliente)[:\s]*([A-ZÁÉÍÓÚÑ][A-ZÁÉÍÓÚÑ\s\.\-]+(?:S\.?A\.?S\.?|S\.?A\.?|LTDA\.?)?)/i', $textoOriginal, $m)) {
            $datos['cliente']['nombre'] = trim($m[1]);
        }

        // NIT del cliente (buscar el segundo NIT)
        preg_match_all('/NIT[:\s]*(\d{3}\.?\d{3}\.?\d{3}[\-\s]?\d)/i', $textoOriginal, $matches);
        if (count($matches[1]) >= 2) {
            $datos['cliente']['nit'] = trim($matches[1][1]);
        } elseif (preg_match('/(?:Cliente|Comprador)[^N]*NIT[:\s]*(\d+)/i', $textoOriginal, $m)) {
            $datos['cliente']['nit'] = trim($m[1]);
        }

        // Dirección del cliente
        if (preg_match('/Direcci[óo]n[:\s]*([^,]+,[^,]+)/i', $textoOriginal, $m)) {
            $datos['cliente']['direccion'] = trim($m[1]);
        }

        // === TOTALES ===
        // Subtotal
        if (preg_match('/Subtotal[:\s]*\$?([\d\.,]+)/i', $textoOriginal, $m)) {
            $datos['totales']['subtotal'] = trim($m[1]);
        }

        // Descuento
        if (preg_match('/Descuento[:\s]*\$?([\d\.,]+)/i', $textoOriginal, $m)) {
            $datos['totales']['descuento'] = trim($m[1]);
        }

        // IVA
        if (preg_match('/\bIVA[:\s]*\$?([\d\.,]+)/i', $textoOriginal, $m)) {
            $datos['totales']['iva'] = trim($m[1]);
        }

        // Propina / Servicio Voluntario
        if (preg_match('/(?:Propina|Servicio\s*Voluntario|Tip)[:\s]*\$?([\d\.,]+)/i', $textoOriginal, $m)) {
            $datos['totales']['propina'] = trim($m[1]);
        }

        // Total
        if (preg_match('/\bTotal[:\s]*\$?([\d\.,]+)/i', $textoOriginal, $m)) {
            $datos['totales']['total'] = trim($m[1]);
        }

        // === CUFE (Código Único de Factura Electrónica) - ESTE ES EL CONTENIDO DEL QR ===
        // El QR de las facturas electrónicas colombianas contiene el CUFE o la URL de validación DIAN
        
        // Inicializar datos del QR
        $datos['qr'] = [];
        
        // Intentar extraer CUFE directamente
        if (preg_match('/CUFE[:\s]*([a-f0-9\s]{90,})/i', $textoOriginal, $m)) {
            $datos['cufe'] = preg_replace('/\s+/', '', trim($m[1]));
        } elseif (preg_match('/([a-f0-9]{90,120})/i', $textoOriginal, $m)) {
            $datos['cufe'] = trim($m[1]);
        }

        if (!empty($datos['cufe'])) {
            $datos['url_validacion'] = 'https://catalogo-vpfe.dian.gov.co/document/searchqr?documentkey=' . $datos['cufe'];
            $datos['qr']['cufe'] = $datos['cufe'];
            $datos['qr']['url_validacion'] = $datos['url_validacion'];
        }

        // === EXTRAER INFORMACIÓN ADICIONAL DEL QR ===
        
        // Número de autorización de facturación
        if (preg_match('/Autorizaci[óo]n[^0-9]*(\d{10,20})/i', $textoOriginal, $m)) {
            $datos['qr']['autorizacion'] = trim($m[1]);
        }

        // Rango de facturación
        if (preg_match('/rango\s*desde\s*([A-Z0-9]+)\s*hasta\s*([A-Z0-9]+)/i', $textoOriginal, $m)) {
            $datos['qr']['rango_desde'] = trim($m[1]);
            $datos['qr']['rango_hasta'] = trim($m[2]);
        }

        // Vigencia de autorización
        if (preg_match('/v[áa]lida\s*desde\s*(\d{4}[\-\/]\d{2}[\-\/]\d{2})\s*hasta\s*(\d{4}[\-\/]\d{2}[\-\/]\d{2})/i', $textoOriginal, $m)) {
            $datos['qr']['vigencia_desde'] = trim($m[1]);
            $datos['qr']['vigencia_hasta'] = trim($m[2]);
        }

        // Fecha y hora de firma digital
        if (preg_match('/FECHA\s*FIRMADO[:\s]*(\d{1,2}\/\d{1,2}\/\d{4})\s*(\d{1,2}:\d{2}:\d{2})/i', $textoOriginal, $m)) {
            $datos['qr']['fecha_firmado'] = trim($m[1]);
            $datos['qr']['hora_firmado'] = trim($m[2]);
        }

        // Firma digital (primeros caracteres)
        if (preg_match('/Firma\s*Digital[:\s]*([A-Za-z0-9+\/=]{20,})/i', $textoOriginal, $m)) {
            $firma = trim($m[1]);
            $datos['qr']['firma_digital'] = strlen($firma) > 50 ? substr($firma, 0, 50) . '...' : $firma;
        }

        // Plataforma de facturación
        if (preg_match('/PLATAFORMA[:\s]*([^\n]+)/i', $textoOriginal, $m)) {
            $datos['qr']['plataforma'] = trim($m[1]);
        }

        // Software de facturación
        if (preg_match('/(?:Software|Proveedor)[:\s]*([^\n]+)/i', $textoOriginal, $m)) {
            $datos['qr']['software'] = trim($m[1]);
        }

        // Hora de emisión
        if (preg_match('/HORA\s*EMISI[ÓO]N[:\s]*(\d{1,2}:\d{2}:\d{2})/i', $textoOriginal, $m)) {
            $datos['qr']['hora_emision'] = trim($m[1]);
        }

        // Tipo de documento
        if (preg_match('/(FACTURA\s*ELECTR[ÓO]NICA\s*DE\s*VENTA)/i', $textoOriginal, $m)) {
            $datos['qr']['tipo_documento'] = trim($m[1]);
        }

        // === EXTRAER TEXTO COMPLETO RELACIONADO AL QR ===
        // Buscar la sección que contiene toda la info del QR (desde Firma Digital hasta el final o CUFE)
        $textoQr = "";
        
        // Extraer sección de firma digital hasta CUFE
        if (preg_match('/Firma\s*Digital[:\s]*(.+?)(?:CUFE|$)/is', $textoOriginal, $m)) {
            $textoQr .= "FIRMA DIGITAL:\n" . trim($m[1]) . "\n\n";
        }
        
        // Extraer información de autorización
        if (preg_match('/(Autorizaci[óo]n\s*factura.+?(?:hasta\s*[A-Z0-9]+\s*\.))/is', $textoOriginal, $m)) {
            $textoQr .= "AUTORIZACIÓN:\n" . trim($m[1]) . "\n\n";
        }
        
        // Extraer plataforma
        if (preg_match('/(PLATAFORMA[:\s]*[^\n]+)/i', $textoOriginal, $m)) {
            $textoQr .= trim($m[1]) . "\n\n";
        }
        
        // Extraer CUFE completo
        if (!empty($datos['cufe'])) {
            $textoQr .= "CUFE:\n" . $datos['cufe'] . "\n\n";
        }
        
        // Extraer URL de validación
        if (!empty($datos['url_validacion'])) {
            $textoQr .= "URL DE VALIDACIÓN DIAN:\n" . $datos['url_validacion'] . "\n";
        }
        
        // Guardar texto completo del QR
        if (!empty($textoQr)) {
            $datos['qr']['texto_completo'] = trim($textoQr);
        }

        // Valor en letras
        if (preg_match('/SON[:\s]*\(([^\)]+)\)/i', $textoOriginal, $m)) {
            $datos['totales']['valor_letras'] = trim($m[1]);
        }

        return $datos;
    }

    /**
     * Cuenta las imágenes en el PDF (para debug)
     */
    private function contarImagenesPdf($pdf): array
    {
        $info = [
            'total_objetos' => 0,
            'imagenes_detectadas' => 0,
            'imagenes_procesables' => 0,
            'detalles' => [],
        ];
        
        try {
            $objects = $pdf->getObjects();
            $info['total_objetos'] = count($objects);
            
            foreach ($objects as $objectId => $object) {
                try {
                    $details = $object->getDetails();
                    
                    if (isset($details['Subtype']) && $details['Subtype'] === 'Image') {
                        $info['imagenes_detectadas']++;
                        
                        $imgInfo = [
                            'id' => $objectId,
                            'width' => $details['Width'] ?? 'N/A',
                            'height' => $details['Height'] ?? 'N/A',
                            'filter' => $details['Filter'] ?? 'N/A',
                        ];
                        
                        // Intentar obtener contenido
                        try {
                            $content = $object->getContent();
                            $imgInfo['content_size'] = strlen($content);
                            
                            // Intentar crear imagen
                            $img = @imagecreatefromstring($content);
                            if ($img !== false) {
                                $imgInfo['procesable'] = true;
                                $imgInfo['real_width'] = imagesx($img);
                                $imgInfo['real_height'] = imagesy($img);
                                $info['imagenes_procesables']++;
                                imagedestroy($img);
                            } else {
                                $imgInfo['procesable'] = false;
                            }
                        } catch (\Exception $e) {
                            $imgInfo['error'] = $e->getMessage();
                        }
                        
                        $info['detalles'][] = $imgInfo;
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
        } catch (\Exception $e) {
            $info['error'] = $e->getMessage();
        }
        
        return $info;
    }

    /**
     * Extrae y lee el código QR del PDF
     */
    private function extraerYLeerQrDelPdf($pdf, string $rutaArchivo): ?string
    {
        try {
            $objects = $pdf->getObjects();
            
            foreach ($objects as $object) {
                try {
                    // Verificar si es un XObject de imagen
                    $details = $object->getDetails();
                    
                    if (!isset($details['Subtype']) || $details['Subtype'] !== 'Image') {
                        continue;
                    }
                    
                    // Obtener contenido de la imagen
                    $content = null;
                    try {
                        $content = $object->getContent();
                    } catch (\Exception $e) {
                        continue;
                    }
                    
                    if (empty($content) || strlen($content) < 500) {
                        continue;
                    }
                    
                    // Intentar crear imagen
                    $img = @imagecreatefromstring($content);
                    
                    if ($img === false) {
                        continue;
                    }
                    
                    $width = imagesx($img);
                    $height = imagesy($img);
                    
                    // Los códigos QR suelen ser cuadrados o casi cuadrados
                    $ratio = $width / max($height, 1);
                    if ($ratio < 0.8 || $ratio > 1.2) {
                        imagedestroy($img);
                        continue;
                    }
                    
                    // Guardar temporalmente
                    $tempPath = sys_get_temp_dir() . '/qr_pdf_' . uniqid() . '.png';
                    imagepng($img, $tempPath);
                    imagedestroy($img);
                    
                    // Intentar leer el QR
                    try {
                        $qrReader = new QrReader($tempPath);
                        $qrText = $qrReader->text();
                        
                        @unlink($tempPath);
                        
                        if (!empty($qrText) && $qrText !== false) {
                            // Verificar si es un QR de factura electrónica
                            if (strpos($qrText, 'NumFac=') !== false || 
                                strpos($qrText, 'dian.gov.co') !== false ||
                                preg_match('/^[a-f0-9]{90,}$/i', $qrText)) {
                                return $qrText;
                            }
                        }
                    } catch (\Exception $e) {
                        @unlink($tempPath);
                    }
                    
                } catch (\Exception $e) {
                    continue;
                }
            }
        } catch (\Exception $e) {
            // Error al procesar
        }
        
        return null;
    }

    /**
     * Extrae códigos QR de las imágenes del PDF (método alternativo)
     */
    private function extraerCodigosQr($pdf, string $rutaArchivo): array
    {
        $qrCodes = [];
        $debug = [];
        $imagenesEncontradas = 0;
        $imagenesProcesadas = 0;
        
        try {
            $objects = $pdf->getObjects();
            $debug[] = "Total objetos en PDF: " . count($objects);
            
            foreach ($objects as $objectId => $object) {
                try {
                    // Método 1: Obtener contenido directo
                    $content = null;
                    
                    // Verificar si es un XObject de imagen
                    $details = $object->getDetails();
                    $isXObjectImage = false;
                    
                    if (isset($details['Subtype']) && $details['Subtype'] === 'Image') {
                        $isXObjectImage = true;
                        $imagenesEncontradas++;
                    }
                    
                    // Intentar obtener el contenido
                    try {
                        $content = $object->getContent();
                    } catch (\Exception $e) {
                        continue;
                    }
                    
                    if (empty($content) || strlen($content) < 100) {
                        continue;
                    }
                    
                    // Detectar si es imagen por headers
                    $isImage = $isXObjectImage;
                    $format = 'unknown';
                    
                    // Detectar JPEG
                    if (strpos($content, "\xFF\xD8\xFF") !== false) {
                        $isImage = true;
                        $format = 'JPEG';
                    }
                    // Detectar PNG
                    elseif (strpos($content, "\x89PNG") !== false || strpos($content, "PNG") !== false) {
                        $isImage = true;
                        $format = 'PNG';
                    }
                    // Detectar GIF
                    elseif (strpos($content, "GIF8") === 0) {
                        $isImage = true;
                        $format = 'GIF';
                    }
                    // Detectar BMP
                    elseif (strpos($content, "BM") === 0) {
                        $isImage = true;
                        $format = 'BMP';
                    }
                    
                    if (!$isImage) {
                        continue;
                    }
                    
                    $imagenesProcesadas++;
                    $tempPath = sys_get_temp_dir() . '/qr_temp_' . uniqid() . '.png';
                    
                    // Intentar crear imagen desde el contenido
                    $img = @imagecreatefromstring($content);
                    
                    if ($img !== false) {
                        $width = imagesx($img);
                        $height = imagesy($img);
                        $debug[] = "Imagen {$imagenesProcesadas}: {$width}x{$height} ({$format})";
                        
                        // Guardar como PNG para el lector QR
                        imagepng($img, $tempPath);
                        imagedestroy($img);
                        
                        // Intentar leer QR
                        try {
                            $qrReader = new QrReader($tempPath);
                            $qrText = $qrReader->text();
                            
                            if (!empty($qrText) && $qrText !== false && $qrText !== '') {
                                $debug[] = "✅ QR encontrado en imagen {$imagenesProcesadas}";
                                $qrCodes[] = [
                                    'contenido' => $qrText,
                                    'datos' => $this->parsearDatosQr($qrText),
                                ];
                            }
                        } catch (\Exception $e) {
                            // No es un QR válido o no se pudo leer
                        }
                        
                        @unlink($tempPath);
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
            
            $debug[] = "Imágenes XObject encontradas: {$imagenesEncontradas}";
            $debug[] = "Imágenes procesadas: {$imagenesProcesadas}";
            $debug[] = "QR codes encontrados: " . count($qrCodes);
            
        } catch (\Exception $e) {
            $debug[] = "Error: " . $e->getMessage();
        }
        
        $this->qrDebug = implode("\n", $debug);
        
        return $qrCodes;
    }

    /**
     * Parsea el contenido del QR para estructurarlo
     */
    private function parsearDatosQr(string $contenido): array
    {
        $datos = [];
        
        // Si es una URL
        if (filter_var($contenido, FILTER_VALIDATE_URL)) {
            $datos['tipo'] = 'URL';
            $datos['url'] = $contenido;
            
            // Extraer parámetros de la URL
            $parsed = parse_url($contenido);
            if (isset($parsed['query'])) {
                parse_str($parsed['query'], $params);
                $datos['parametros'] = $params;
            }
        }
        // Si es JSON
        elseif ($json = json_decode($contenido, true)) {
            $datos['tipo'] = 'JSON';
            $datos['datos'] = $json;
        }
        // Si parece un CUFE (código único de factura electrónica)
        elseif (preg_match('/^[a-f0-9]{90,}$/i', $contenido)) {
            $datos['tipo'] = 'CUFE';
            $datos['cufe'] = $contenido;
        }
        // Texto plano con posibles pares clave:valor
        else {
            $datos['tipo'] = 'Texto';
            $lineas = preg_split('/[\n\r]+/', $contenido);
            foreach ($lineas as $linea) {
                if (strpos($linea, ':') !== false) {
                    list($clave, $valor) = explode(':', $linea, 2);
                    $datos[trim($clave)] = trim($valor);
                }
            }
        }
        
        return $datos;
    }

    public function resetContent(): void
    {
        $this->pdfContent = null;
        $this->fileName = null;
        $this->pageCount = null;
        $this->qrCodes = [];
        $this->qrDebug = null;
        $this->datosFactura = null;
        $this->qrScannedData = null;
        $this->qrParsedData = null;
    }

    /**
     * Procesa un código QR escaneado desde la cámara
     */
    public function processQrCode(string $qrContent): void
    {
        $this->qrScannedData = $qrContent;
        $this->qrParsedData = $this->parsearContenidoQr($qrContent);

        Notification::make()
            ->title('¡Código QR procesado!')
            ->body('Se ha leído el contenido del código QR')
            ->success()
            ->send();
    }

    /**
     * Parsea el contenido del QR de factura electrónica colombiana
     */
    private function parsearContenidoQr(string $contenido): array
    {
        $datos = [];
        $datos['contenido_original'] = $contenido;

        // Detectar formato de factura electrónica colombiana (NumFac=... FecFac=... etc.)
        if (preg_match('/NumFac=/', $contenido)) {
            $datos['tipo'] = 'Factura Electrónica DIAN';
            
            // Parsear todos los campos del QR de factura electrónica
            $campos = [
                'NumFac' => 'Número de Factura',
                'FecFac' => 'Fecha de Factura',
                'HorFac' => 'Hora de Factura',
                'NitFac' => 'NIT Facturador',
                'DocAdq' => 'Documento Adquirente',
                'ValFac' => 'Valor Factura (sin IVA)',
                'ValIva' => 'Valor IVA',
                'ValOtroIm' => 'Otros Impuestos',
                'ValTolFac' => 'Valor Total',
                'CUFE' => 'CUFE',
                'QRCode' => 'URL Validación DIAN',
            ];

            foreach ($campos as $clave => $nombre) {
                if (preg_match('/' . $clave . '=([^\s]+)/i', $contenido, $m)) {
                    $valor = trim($m[1]);
                    $datos[$nombre] = $valor;
                    
                    // Guardar también con clave original
                    $datos['_raw'][$clave] = $valor;
                }
            }

            // Formatear valores monetarios
            if (isset($datos['Valor Factura (sin IVA)'])) {
                $datos['Valor Factura (sin IVA)'] = '$' . number_format((float)$datos['Valor Factura (sin IVA)'], 2, ',', '.');
            }
            if (isset($datos['Valor IVA'])) {
                $datos['Valor IVA'] = '$' . number_format((float)$datos['Valor IVA'], 2, ',', '.');
            }
            if (isset($datos['Otros Impuestos'])) {
                $datos['Otros Impuestos'] = '$' . number_format((float)$datos['Otros Impuestos'], 2, ',', '.');
            }
            if (isset($datos['Valor Total'])) {
                $datos['Valor Total'] = '$' . number_format((float)$datos['Valor Total'], 2, ',', '.');
            }
        }
        // Si es URL de la DIAN
        elseif (str_contains($contenido, 'dian.gov.co')) {
            $datos['tipo'] = 'URL DIAN';
            $datos['URL Validación'] = $contenido;

            if (preg_match('/documentkey=([a-f0-9]+)/i', $contenido, $m)) {
                $datos['CUFE'] = $m[1];
            }
        }
        // Si es una URL general
        elseif (filter_var($contenido, FILTER_VALIDATE_URL)) {
            $datos['tipo'] = 'URL';
            $datos['url'] = $contenido;

            $parsed = parse_url($contenido);
            if (isset($parsed['query'])) {
                parse_str($parsed['query'], $params);
                foreach ($params as $key => $value) {
                    $datos[$key] = $value;
                }
            }
        }
        // Si parece un CUFE directo
        elseif (preg_match('/^[a-f0-9]{90,}$/i', $contenido)) {
            $datos['tipo'] = 'CUFE';
            $datos['CUFE'] = $contenido;
            $datos['URL Validación'] = 'https://catalogo-vpfe.dian.gov.co/document/searchqr?documentkey=' . $contenido;
        }
        // Texto con formato clave=valor o clave:valor
        else {
            $datos['tipo'] = 'Texto';
            // Intentar parsear como pares clave=valor separados por espacios
            preg_match_all('/([A-Za-z]+)=([^\s]+)/', $contenido, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $datos[$match[1]] = $match[2];
            }
        }

        return $datos;
    }

    /**
     * Extrae los productos de la factura usando OpenAI GPT-4
     */
    public function extraerProductosConIA(): void
    {
        if (empty($this->pdfContent)) {
            Notification::make()
                ->title('Error')
                ->body('Primero debes subir un PDF')
                ->danger()
                ->send();
            return;
        }

        // Aumentar tiempo de ejecución para la llamada a OpenAI
        set_time_limit(300); // 5 minutos

        $this->isProcessingAI = true;
        $this->aiError = null;
        $this->productosIA = null;

        try {
            $modelo = config('openai.model', 'gpt-5.5');
            // Los modelos de razonamiento (gpt-5 en adelante, o1, o3, o4...)
            // no aceptan max_tokens ni temperature distinta de 1.
            $esRazonamiento = (bool) preg_match('/^(gpt-([5-9]|\d{2,})|o\d)/i', $modelo);
            $parametrosModelo = $esRazonamiento
                ? ['max_completion_tokens' => 16000, 'reasoning_effort' => 'low']
                : ['max_tokens' => 4000, 'temperature' => 0.1];

            $result = OpenAI::chat()->create([
                'model' => $modelo,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        "role" => "system",
                        "content" => "Eres un modelo avanzado de extracción de datos que procesa texto de facturas electrónicas colombianas y genera JSON estructurado. Tu tarea es identificar y extraer:

1. PRODUCTOS: Para cada línea de producto extrae:
   - 'codigo': código del producto
   - 'cantidad': cantidad
   - 'producto': descripción completa del producto
   - 'unidad_medida': unidad de medida (ej: 94, UN, KG)
   - 'precio_unitario': precio unitario
   - 'descuento': valor del descuento
   - 'impuestos': array con los impuestos aplicados, donde cada impuesto tiene:
     * 'nombre': nombre del impuesto (ej: IVA, INC, etc.)
     * 'porcentaje': porcentaje del impuesto (ej: 19, 5, etc.)
     * 'monto': monto/valor del impuesto calculado
   - 'subtotal': subtotal de la línea

2. INFORMACIÓN DE LA FACTURA: número, fecha de emisión, fecha de vencimiento, forma de pago
3. DATOS DEL EMISOR: nombre/razón social, NIT, dirección, teléfono, email, régimen tributario
4. DATOS DEL CLIENTE: nombre/razón social, NIT o cédula, dirección, teléfono, email
5. TOTALES: subtotal, descuento total, base gravable, IVA, otros impuestos, total
6. INFORMACIÓN DEL QR/CUFE: El QR de las facturas electrónicas colombianas contiene datos como NumFac (número factura), FecFac (fecha), HorFac (hora), NitFac (NIT facturador), DocAdq (documento adquirente), ValFac (valor base), ValIva (IVA), ValOtroIm (otros impuestos), ValTolFac (total), CUFE (código único de 96 caracteres hexadecimales), y QRCode (URL de validación DIAN). Extrae estos datos si los encuentras.

IMPORTANTE: En las facturas colombianas, la columna IMPUESTOS tiene subcampos NOM (nombre), % o VAL (porcentaje o valor), y MONTO (valor calculado). Los impuestos más comunes son:
- IVA (Impuesto al Valor Agregado): típicamente 19%, 5% o 0%
- INC (Impuesto Nacional al Consumo): típicamente 4%, 8% o 16%

Asegúrate de extraer TODOS los impuestos para cada producto, incluyendo tanto IVA como INC si están presentes. Cada impuesto debe tener su nombre, porcentaje y monto.

Los campos numéricos deben ser números, no strings. Responde SOLO con un objeto JSON válido."
                    ],
                    [
                        "role" => "user",
                        "content" => "Aquí está el texto de una factura electrónica colombiana. Necesito extraer TODA la información en formato JSON estructurado.

Formato de respuesta esperado:
{
  \"factura\": {
    \"numero\": \"string\",
    \"fecha_emision\": \"string\",
    \"fecha_vencimiento\": \"string\",
    \"forma_pago\": \"string\",
    \"moneda\": \"COP\",
    \"emisor\": {
      \"nombre\": \"string\",
      \"nit\": \"string\",
      \"direccion\": \"string\",
      \"telefono\": \"string\",
      \"email\": \"string\",
      \"regimen\": \"string\"
    },
    \"cliente\": {
      \"nombre\": \"string\",
      \"documento\": \"string\",
      \"tipo_documento\": \"NIT o CC\",
      \"direccion\": \"string\"
    },
    \"totales\": {
      \"subtotal\": 0.00,
      \"descuento\": 0.00,
      \"base_gravable\": 0.00,
      \"iva\": 0.00,
      \"otros_impuestos\": 0.00,
      \"propina\": 0.00,
      \"total\": 0.00
    }
  },
  \"productos\": [
    {
      \"codigo\": \"string\",
      \"cantidad\": 0,
      \"producto\": \"string (descripción completa)\",
      \"unidad_medida\": \"string\",
      \"precio_unitario\": 0.00,
      \"descuento\": 0.00,
      \"impuestos\": [
        {
          \"nombre\": \"IVA\",
          \"porcentaje\": 19,
          \"monto\": 0.00
        }
      ],
      \"subtotal\": 0.00
    }
  ],
  \"qr_data\": {
    \"NumFac\": \"string\",
    \"FecFac\": \"string\",
    \"HorFac\": \"string\",
    \"NitFac\": \"string\",
    \"DocAdq\": \"string\",
    \"ValFac\": 0.00,
    \"ValIva\": 0.00,
    \"ValOtroIm\": 0.00,
    \"ValTolFac\": 0.00,
    \"CUFE\": \"string (96 caracteres hex)\",
    \"url_validacion\": \"string (URL DIAN)\"
  }
}

Texto de la factura:
<<<" . $this->pdfContent . ">>>"
                    ]
                ],
                ...$parametrosModelo,
            ]);

            $jsonResponse = $result->choices[0]->message->content;
            $this->productosIA = json_decode($jsonResponse, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Error al parsear la respuesta de OpenAI: ' . json_last_error_msg());
            }

            // Contar productos extraídos
            $numProductos = count($this->productosIA['productos'] ?? []);
            
            Notification::make()
                ->title('¡Factura procesada con IA!')
                ->body("Se extrajeron {$numProductos} producto(s) de la factura: {$this->fileName}")
                ->success()
                ->send();

        } catch (\Exception $e) {
            $this->aiError = $e->getMessage();
            
            Notification::make()
                ->title('Error al procesar con IA')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        $this->isProcessingAI = false;
    }

    /**
     * Resetea los datos de la extracción con IA
     */
    public function resetProductosIA(): void
    {
        $this->productosIA = null;
        $this->aiError = null;
    }

    public function copyToClipboard(): void
    {
        $this->dispatch('copy-to-clipboard', content: $this->pdfContent);

        Notification::make()
            ->title('¡Copiado!')
            ->body('El contenido se ha copiado al portapapeles')
            ->success()
            ->duration(2000)
            ->send();
    }

    /**
     * Guarda la factura extraída en la base de datos
     */
    public function guardarFactura(): void
    {
        if (empty($this->productosIA)) {
            Notification::make()
                ->title('Error')
                ->body('No hay datos de factura para guardar')
                ->danger()
                ->send();
            return;
        }

        $this->isSaving = true;

        try {
            DB::beginTransaction();

            // Obtener datos del QR
            $qrData = $this->productosIA['qr_data'] ?? [];
            $facturaData = $this->productosIA['factura'] ?? [];
            
            // NIT del facturador (proveedor/emisor)
            $nitFac = $qrData['NitFac'] ?? $facturaData['emisor']['nit'] ?? null;
            // Documento del adquirente (cliente)
            $docAdq = $qrData['DocAdq'] ?? $facturaData['cliente']['documento'] ?? null;

            // Verificar si la factura ya existe
            // por número o por CUFE: la misma factura puede llegar con el
            // número escrito distinto (QR vs. texto), pero el CUFE es único.
            $numeroFactura = $qrData['NumFac'] ?? $facturaData['numero'] ?? null;
            $cufeFactura = $qrData['CUFE'] ?? null;
            if ($numeroFactura || $cufeFactura) {
                $facturaExistente = Factura::query()
                    ->where(function ($q) use ($numeroFactura, $cufeFactura) {
                        if ($numeroFactura) {
                            $q->orWhere('numero', $numeroFactura);
                        }
                        if ($cufeFactura) {
                            $q->orWhere('cufe', $cufeFactura);
                        }
                    })
                    ->first();
                if ($facturaExistente) {
                    DB::rollBack();
                    Notification::make()
                        ->title('Factura Duplicada')
                        ->body("Esta factura ya está registrada en el sistema como la número {$facturaExistente->numero} (ID {$facturaExistente->id})")
                        ->warning()
                        ->send();
                    $this->isSaving = false;
                    return;
                }
            }

            // Obtener datos del emisor (proveedor)
            $emisor = $facturaData['emisor'] ?? [];
            
            // Obtener datos del cliente
            $clienteInfo = $facturaData['cliente'] ?? [];

            // Variables para tracking
            $proveedorCreado = false;
            $clienteCreado = false;
            $cliente = null;
            $proveedor = null;

            // 1. PRIMERO: Buscar o crear el CLIENTE (adquirente)
            // Se crea primero porque el proveedor necesita el cliente_id
            $clienteId = null;
            $docLimpio = $this->limpiarNit($docAdq);
            
            if ($docLimpio) {
                $cliente = Cliente::where('nro_documento', $docLimpio)->first();
                
                if (!$cliente) {
                    // Crear nuevo cliente con todos los datos
                    $cliente = Cliente::create([
                        'nro_documento' => $docLimpio,
                        'nombres' => $clienteInfo['nombre'] ?? $clienteInfo['razon_social'] ?? 'Cliente ' . $docLimpio,
                        'apellidos' => $clienteInfo['apellidos'] ?? '',
                        'celular' => $clienteInfo['telefono'] ?? $clienteInfo['celular'] ?? '',
                        'email' => $clienteInfo['email'] ?? '',
                        'direccion' => $clienteInfo['direccion'] ?? null,
                        'ciudad_id' => 1,
                        'estado' => true,
                        'user_id' => Auth::id(),
                    ]);
                    $clienteCreado = true;
                } else {
                    // Actualizar datos del cliente si hay información nueva
                    $updateData = [];
                    if (!empty($clienteInfo['nombre']) && $cliente->nombres === 'Cliente ' . $docLimpio) {
                        $updateData['nombres'] = $clienteInfo['nombre'];
                    }
                    if (!empty($clienteInfo['telefono']) && empty($cliente->celular)) {
                        $updateData['celular'] = $clienteInfo['telefono'];
                    }
                    if (!empty($clienteInfo['email']) && empty($cliente->email)) {
                        $updateData['email'] = $clienteInfo['email'];
                    }
                    if (!empty($clienteInfo['direccion']) && empty($cliente->direccion)) {
                        $updateData['direccion'] = $clienteInfo['direccion'];
                    }
                    if (!empty($updateData)) {
                        $cliente->update($updateData);
                    }
                }
                $clienteId = $cliente->id;
            }

            // 2. DESPUÉS: Buscar o crear el PROVEEDOR (emisor) con el cliente_id
            $proveedorId = null;
            $nitLimpio = $this->limpiarNit($nitFac);
            
            if ($nitLimpio) {
                $proveedor = Provedores::where('nro_documento', $nitLimpio)->first();
                
                if (!$proveedor) {
                    // Crear nuevo proveedor con todos los datos del emisor + cliente_id
                    $proveedor = Provedores::create([
                        'nro_documento' => $nitLimpio,
                        'nombres' => $emisor['nombre'] ?? $emisor['razon_social'] ?? 'Proveedor ' . $nitLimpio,
                        'apellidos' => '',
                        'celular' => $emisor['telefono'] ?? $emisor['celular'] ?? '',
                        'email' => $emisor['email'] ?? '',
                        'direccion' => $emisor['direccion'] ?? null,
                        'ciudad_id' => 1,
                        'estado' => true,
                        'user_id' => Auth::id(),
                        'cliente_id' => $clienteId, // Relación con el cliente
                    ]);
                    $proveedorCreado = true;
                } else {
                    // Actualizar datos del proveedor si hay información nueva
                    $updateData = [];
                    if (!empty($emisor['nombre']) && $proveedor->nombres === 'Proveedor ' . $nitLimpio) {
                        $updateData['nombres'] = $emisor['nombre'];
                    }
                    if (!empty($emisor['telefono']) && empty($proveedor->celular)) {
                        $updateData['celular'] = $emisor['telefono'];
                    }
                    if (!empty($emisor['email']) && empty($proveedor->email)) {
                        $updateData['email'] = $emisor['email'];
                    }
                    if (!empty($emisor['direccion']) && empty($proveedor->direccion)) {
                        $updateData['direccion'] = $emisor['direccion'];
                    }
                    // Actualizar cliente_id si no tiene uno asignado
                    if (empty($proveedor->cliente_id) && $clienteId) {
                        $updateData['cliente_id'] = $clienteId;
                    }
                    if (!empty($updateData)) {
                        $proveedor->update($updateData);
                    }
                }
                $proveedorId = $proveedor->id;
            }

            // 3. Crear la FACTURA
            $factura = Factura::create([
                'numero' => $numeroFactura,
                'fecha_emision' => $this->parsearFecha($qrData['FecFac'] ?? $facturaData['fecha_emision'] ?? null),
                'hora_emision' => $this->parsearHora($qrData['HorFac'] ?? null),
                'fecha_vencimiento' => $this->parsearFecha($facturaData['fecha_vencimiento'] ?? null),
                'valor_base' => $this->parsearValor($qrData['ValFac'] ?? $facturaData['totales']['subtotal'] ?? 0),
                'valor_iva' => $this->parsearValor($qrData['ValIva'] ?? $facturaData['totales']['iva'] ?? 0),
                'otros_impuestos' => $this->parsearValor($qrData['ValOtroIm'] ?? $facturaData['totales']['otros_impuestos'] ?? 0),
                'valor_total' => $this->parsearValor($qrData['ValTolFac'] ?? $facturaData['totales']['total'] ?? 0),
                'cufe' => $qrData['CUFE'] ?? null,
                'url_validacion' => $qrData['url_validacion'] ?? null,
                'nit_facturador' => $this->limpiarNit($nitFac),
                'doc_adquirente' => $this->limpiarNit($docAdq),
                'forma_pago' => $facturaData['forma_pago'] ?? null,
                'moneda' => $facturaData['moneda'] ?? 'COP',
                'productos' => $this->productosIA['productos'] ?? [],
                'datos_completos' => $this->productosIA,
                'archivo_pdf' => $this->fileName,
                'proveedor_id' => $proveedorId,
                'cliente_id' => $clienteId,
                'user_id' => Auth::id(),
                'estado' => true,
            ]);

            // 4. Guardar los DETALLES de la factura en la tabla detalle_factura
            $productos = $this->productosIA['productos'] ?? [];
            $productosConCuentaReutilizada = 0;

            // Las líneas deben quedar SIN impuesto (el cruce lo suma aparte).
            $lineas = [];
            foreach ($productos as $i => $producto) {
                $impuestoLinea = null;
                if (!empty($producto['impuestos']) && is_array($producto['impuestos'])) {
                    $impuestoLinea = 0.0;
                    foreach ($producto['impuestos'] as $imp) {
                        $impuestoLinea += $this->parsearValor($imp['monto'] ?? 0);
                    }
                }
                $lineas[$i] = [
                    'subtotal' => $this->parsearValor($producto['subtotal'] ?? 0),
                    'impuesto' => $impuestoLinea,
                    'propina' => Factura::nombreProductoParecePropina($producto['producto'] ?? ''),
                ];
            }
            $subtotalesAjustados = Factura::subtotalesSinImpuesto(
                $lineas,
                (float) $factura->valor_base,
                (float) $factura->valor_iva + (float) $factura->otros_impuestos
            );

            foreach ($productos as $i => $producto) {
                $nombreProducto = $producto['producto'] ?? '';
                $cuentaContable = null;
                $conceptoId = null;
                
                // Buscar si este producto ya tiene una cuenta contable asignada en conceptos anteriores
                if ($clienteId && !empty($nombreProducto)) {
                    $cuentaContable = Concepto::buscarCuentaContablePorProducto($nombreProducto, $clienteId);
                    if ($cuentaContable) {
                        $productosConCuentaReutilizada++;
                    }
                }
                
                // Crear el concepto para este producto
                if ($clienteId && !empty($nombreProducto)) {
                    $concepto = Concepto::create([
                        'nombre' => $nombreProducto,
                        'cuenta_contable' => $cuentaContable,
                        'cliente_id' => $clienteId,
                        'factura_id' => $factura->id,
                        'estado' => true,
                    ]);
                    $conceptoId = $concepto->id;
                }
                
                DetalleFactura::create([
                    'factura_id' => $factura->id,
                    'producto' => $nombreProducto,
                    'cantidad' => (int) ($producto['cantidad'] ?? 1),
                    'precio_unitario' => $this->parsearValor($producto['precio_unitario'] ?? 0),
                    'descuento' => $this->parsearValor($producto['descuento'] ?? 0),
                    'subtotal' => $subtotalesAjustados[$i] ?? $lineas[$i]['subtotal'],
                    'iva' => $this->parsearValor($producto['iva'] ?? 0),
                    'cuenta_contable' => $cuentaContable,
                    'concepto_id' => $conceptoId,
                ]);
            }

            DB::commit();

            $this->facturaGuardada = true;
            $this->facturaId = $factura->id;

            // Construir mensaje detallado
            $detalles = [];
            if ($proveedorCreado) {
                $detalles[] = "✅ Proveedor creado: " . ($proveedor->nombres ?? $nitLimpio);
            } else if ($proveedorId) {
                $detalles[] = "📌 Proveedor existente: " . ($proveedor->nombres ?? $nitLimpio);
            }
            if ($clienteCreado) {
                $detalles[] = "✅ Cliente creado: " . ($cliente->nombres ?? $docLimpio);
            } else if ($clienteId) {
                $detalles[] = "📌 Cliente existente: " . ($cliente->nombres ?? $docLimpio);
            }
            $detalles[] = "✅ Factura #{$numeroFactura} guardada";
            $detalles[] = "✅ " . count($productos) . " producto(s) cargados con sus conceptos";
            if ($productosConCuentaReutilizada > 0) {
                $detalles[] = "🔄 {$productosConCuentaReutilizada} producto(s) con cuenta contable reutilizada";
            }

            Notification::make()
                ->title('¡Guardado Exitoso!')
                ->body(implode("\n", $detalles))
                ->success()
                ->duration(8000)
                ->send();

        } catch (\Exception $e) {
            DB::rollBack();
            
            Notification::make()
                ->title('Error al guardar')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        $this->isSaving = false;
    }

    private function limpiarNit(?string $nit): ?string
    {
        if (empty($nit)) {
            return null;
        }
        return Cliente::normalizarNit($nit);
    }

    /**
     * Parsea una fecha en varios formatos
     */
    private function parsearFecha(?string $fecha): ?string
    {
        if (empty($fecha)) {
            return null;
        }

        // Limpiar - remover la hora si viene incluida
        $fecha = trim($fecha);
        
        // Si tiene hora incluida (ej: "14/11/2025 07:30:13 p. m."), extraer solo la fecha
        if (preg_match('/^(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})/', $fecha, $matches)) {
            $fecha = $matches[1];
        } elseif (preg_match('/^(\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2})/', $fecha, $matches)) {
            $fecha = $matches[1];
        }

        // Intentar varios formatos
        $formatos = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd/m/y', 'd-m-y'];
        
        foreach ($formatos as $formato) {
            $date = \DateTime::createFromFormat($formato, $fecha);
            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * Parsea un valor monetario a número
     */
    private function parsearValor($valor): float
    {
        if (is_numeric($valor)) {
            return (float) $valor;
        }
        
        if (is_string($valor)) {
            // Remover símbolos de moneda, puntos de miles y convertir coma decimal
            $valor = preg_replace('/[^0-9,.]/', '', $valor);
            $valor = str_replace('.', '', $valor); // Quitar puntos de miles
            $valor = str_replace(',', '.', $valor); // Coma a punto decimal
            return (float) $valor;
        }
        
        return 0.0;
    }

    /**
     * Parsea una hora en varios formatos (incluyendo AM/PM en español)
     */
    private function parsearHora(?string $hora): ?string
    {
        if (empty($hora)) {
            return null;
        }

        // Limpiar la hora
        $hora = trim($hora);
        
        // Convertir formatos en español a inglés
        $hora = str_ireplace([' p. m.', ' p.m.', ' pm', ' PM'], ' PM', $hora);
        $hora = str_ireplace([' a. m.', ' a.m.', ' am', ' AM'], ' AM', $hora);
        
        // Intentar varios formatos
        $formatos = [
            'H:i:s',      // 19:30:13
            'H:i',        // 19:30
            'h:i:s A',    // 07:30:13 PM
            'h:i A',      // 07:30 PM
            'g:i:s A',    // 7:30:13 PM
            'g:i A',      // 7:30 PM
        ];
        
        foreach ($formatos as $formato) {
            $time = \DateTime::createFromFormat($formato, $hora);
            if ($time !== false) {
                return $time->format('H:i:s');
            }
        }

        // Si no se pudo parsear, intentar extraer solo los números
        if (preg_match('/(\d{1,2}):(\d{2}):?(\d{2})?/', $hora, $matches)) {
            $h = (int) $matches[1];
            $m = $matches[2];
            $s = $matches[3] ?? '00';
            
            // Verificar si es PM
            if (stripos($hora, 'pm') !== false || stripos($hora, 'p.m') !== false || stripos($hora, 'p. m') !== false) {
                if ($h < 12) {
                    $h += 12;
                }
            } elseif (stripos($hora, 'am') !== false || stripos($hora, 'a.m') !== false || stripos($hora, 'a. m') !== false) {
                if ($h == 12) {
                    $h = 0;
                }
            }
            
            return sprintf('%02d:%s:%s', $h, $m, $s);
        }

        return null;
    }

    /**
     * Resetea todo para procesar una nueva factura
     */
    public function nuevaFactura(): void
    {
        $this->resetContent();
        $this->productosIA = null;
        $this->aiError = null;
        $this->facturaGuardada = false;
        $this->facturaId = null;
        $this->data = [];
        
        Notification::make()
            ->title('Listo')
            ->body('Puedes subir una nueva factura')
            ->info()
            ->send();
    }
}

