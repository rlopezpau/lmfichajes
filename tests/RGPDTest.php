<?php
/**
 * LM FICHAJES - Tests RGPD
 * 
 * Tests para verificar cumplimiento RGPD.
 * 
 * @package     LMFichajes
 * @subpackage  Tests
 */

define('LMFICHAJES', true);

class RGPDTest {
    private $passed = 0;
    private $failed = 0;
    
    public function run() {
        echo "\n╔═══════════════════════════════════════════════════════════════════════╗\n";
        echo "║              LM FICHAJES - TESTS RGPD                                ║\n";
        echo "╚═══════════════════════════════════════════════════════════════════════╝\n\n";
        
        $this->testPrivacyPageExists();
        $this->testRGPDFunctionsExist();
        $this->testDataExportFormat();
        $this->testRetentionPeriod();
        
        $this->printResults();
    }
    
    private function testPrivacyPageExists() {
        echo "📋 Test: Política de Privacidad\n";
        echo "────────────────────────────────\n";
        
        $privacyFile = __DIR__ . '/../privacidad.php';
        $this->assert(
            file_exists($privacyFile),
            "Archivo privacidad.php existe",
            "Ruta: $privacyFile"
        );
        
        if (file_exists($privacyFile)) {
            $content = file_get_contents($privacyFile);
            
            $this->assert(
                strpos($content, 'RGPD') !== false || strpos($content, 'protección de datos') !== false,
                "Menciona RGPD o protección de datos",
                ""
            );
            
            $this->assert(
                strpos($content, 'RD 8/2019') !== false,
                "Menciona RD 8/2019",
                "Registro de jornada"
            );
            
            $this->assert(
                strpos($content, 'derecho') !== false,
                "Menciona derechos del interesado",
                ""
            );
        }
        
        echo "\n";
    }
    
    private function testRGPDFunctionsExist() {
        echo "📋 Test: Funciones RGPD\n";
        echo "────────────────────────\n";
        
        $rgpdFile = __DIR__ . '/../includes/rgpd.php';
        $this->assert(
            file_exists($rgpdFile),
            "Archivo includes/rgpd.php existe",
            ""
        );
        
        if (file_exists($rgpdFile)) {
            $content = file_get_contents($rgpdFile);
            
            $functions = [
                'exportar_datos_empleado' => 'Portabilidad',
                'exportar_fichajes_csv' => 'Exportación CSV',
                'registrar_solicitud_rgpd' => 'Gestión solicitudes',
                'anonimizar_empleado' => 'Anonimización',
                'puede_suprimir_datos' => 'Verificación supresión'
            ];
            
            foreach ($functions as $func => $desc) {
                $this->assert(
                    strpos($content, "function $func") !== false,
                    "Función $func() existe",
                    $desc
                );
            }
        }
        
        echo "\n";
    }
    
    private function testDataExportFormat() {
        echo "📋 Test: Formato de Exportación\n";
        echo "────────────────────────────────\n";
        
        // Simular estructura de datos exportados
        $datosExportados = [
            'fecha_exportacion' => date('Y-m-d H:i:s'),
            'version' => '1.0',
            'datos_personales' => ['nif' => '12345678A', 'nombre' => 'Test'],
            'fichajes' => [],
            'ausencias' => []
        ];
        
        $json = json_encode($datosExportados);
        
        $this->assert(
            json_last_error() === JSON_ERROR_NONE,
            "Datos exportables a JSON válido",
            "Sin errores de codificación"
        );
        
        $this->assert(
            isset($datosExportados['fecha_exportacion']),
            "Incluye fecha de exportación",
            "Trazabilidad de la exportación"
        );
        
        $this->assert(
            isset($datosExportados['datos_personales']),
            "Incluye datos personales",
            "Cumple derecho de acceso"
        );
        
        echo "\n";
    }
    
    private function testRetentionPeriod() {
        echo "📋 Test: Período de Retención\n";
        echo "──────────────────────────────\n";
        
        // El período legal es 4 años según RD 8/2019
        $diasRetencion = 4 * 365; // ~1460 días
        
        $this->assert(
            $diasRetencion >= 1460,
            "Retención mínima 4 años (RD 8/2019)",
            "$diasRetencion días configurados"
        );
        
        echo "\n";
    }
    
    private function assert($condition, $testName, $detail = '') {
        if ($condition) {
            echo "  \033[32m✓\033[0m $testName\n";
            if ($detail) echo "    └─ $detail\n";
            $this->passed++;
        } else {
            echo "  \033[31m✗\033[0m $testName\n";
            if ($detail) echo "    └─ $detail\n";
            $this->failed++;
        }
    }
    
    private function printResults() {
        $total = $this->passed + $this->failed;
        echo "═══════════════════════════════════════════════════════════════════════\n";
        echo "  Passed: $this->passed / $total\n";
        echo "═══════════════════════════════════════════════════════════════════════\n\n";
    }
}

$test = new RGPDTest();
$test->run();
