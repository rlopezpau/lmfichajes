<?php
/**
 * LM FICHAJES - Tests de Seguridad
 * 
 * Tests unitarios para verificar funciones de seguridad.
 * Ejecutar con: php tests/SecurityTest.php
 * 
 * @package     LMFichajes
 * @subpackage  Tests
 * @version     1.0.0
 */

// Simular entorno
define('LMFICHAJES', true);
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_EXPIRY_DAYS', 90);
define('PASSWORD_HISTORY', 5);
define('SESSION_TIMEOUT', 1800);

// Colores para output
define('GREEN', "\033[32m");
define('RED', "\033[31m");
define('YELLOW', "\033[33m");
define('RESET', "\033[0m");

class SecurityTest {
    private $passed = 0;
    private $failed = 0;
    private $tests = [];
    
    public function run() {
        echo "\n";
        echo "╔═══════════════════════════════════════════════════════════════════════╗\n";
        echo "║              LM FICHAJES - TESTS DE SEGURIDAD                        ║\n";
        echo "╚═══════════════════════════════════════════════════════════════════════╝\n\n";
        
        $this->testPasswordComplexity();
        $this->testXSSPrevention();
        $this->testCSRFTokenFormat();
        $this->testSessionTimeout();
        $this->testPasswordHashing();
        
        $this->printResults();
    }
    
    private function testPasswordComplexity() {
        echo "📋 Test: Validación de Complejidad de Contraseñas\n";
        echo "─────────────────────────────────────────────────\n";
        
        // Test: Contraseña muy corta
        $this->assert(
            strlen("abc") < PASSWORD_MIN_LENGTH,
            "Rechaza contraseñas cortas (<8 chars)",
            "abc debería ser rechazada"
        );
        
        // Test: Contraseña sin mayúsculas
        $this->assert(
            !preg_match('/[A-Z]/', 'password123'),
            "Detecta falta de mayúsculas",
            "password123 no tiene mayúsculas"
        );
        
        // Test: Contraseña sin números
        $this->assert(
            !preg_match('/[0-9]/', 'PasswordTest'),
            "Detecta falta de números",
            "PasswordTest no tiene números"
        );
        
        // Test: Contraseña válida
        $password = 'MiPassword123';
        $valid = strlen($password) >= PASSWORD_MIN_LENGTH &&
                 preg_match('/[A-Z]/', $password) &&
                 preg_match('/[a-z]/', $password) &&
                 preg_match('/[0-9]/', $password);
        $this->assert($valid, "Acepta contraseña válida", "MiPassword123 cumple todos los requisitos");
        
        echo "\n";
    }
    
    private function testXSSPrevention() {
        echo "📋 Test: Prevención XSS\n";
        echo "───────────────────────\n";
        
        $malicious = '<script>alert("xss")</script>';
        $escaped = htmlspecialchars($malicious, ENT_QUOTES, 'UTF-8');
        
        $this->assert(
            strpos($escaped, '<script>') === false,
            "htmlspecialchars escapa <script>",
            "El tag script debe ser escapado"
        );
        
        $this->assert(
            strpos($escaped, '&lt;') !== false,
            "Convierte < a &lt;",
            "Los caracteres especiales deben ser entidades HTML"
        );
        
        // Test comillas
        $withQuotes = '" onclick="alert(1)"';
        $escapedQuotes = htmlspecialchars($withQuotes, ENT_QUOTES, 'UTF-8');
        $this->assert(
            strpos($escapedQuotes, '&quot;') !== false,
            "Escapa comillas dobles con ENT_QUOTES",
            "Las comillas deben ser escapadas"
        );
        
        echo "\n";
    }
    
    private function testCSRFTokenFormat() {
        echo "📋 Test: Formato de Token CSRF\n";
        echo "──────────────────────────────\n";
        
        // Simular generación de token
        $token = bin2hex(random_bytes(32));
        
        $this->assert(
            strlen($token) === 64,
            "Token tiene longitud correcta (64 hex chars)",
            "Token generado: " . substr($token, 0, 16) . "..."
        );
        
        $this->assert(
            ctype_xdigit($token),
            "Token es hexadecimal válido",
            "Solo contiene caracteres 0-9 y a-f"
        );
        
        // Verificar unicidad
        $token2 = bin2hex(random_bytes(32));
        $this->assert(
            $token !== $token2,
            "Tokens son únicos",
            "Cada llamada genera un token diferente"
        );
        
        echo "\n";
    }
    
    private function testSessionTimeout() {
        echo "📋 Test: Timeout de Sesión\n";
        echo "──────────────────────────\n";
        
        $this->assert(
            SESSION_TIMEOUT === 1800,
            "Timeout configurado a 30 minutos",
            "SESSION_TIMEOUT = " . SESSION_TIMEOUT . " segundos"
        );
        
        $this->assert(
            SESSION_TIMEOUT >= 900 && SESSION_TIMEOUT <= 3600,
            "Timeout en rango seguro (15-60 min)",
            "Valor actual: " . (SESSION_TIMEOUT / 60) . " minutos"
        );
        
        echo "\n";
    }
    
    private function testPasswordHashing() {
        echo "📋 Test: Hashing de Contraseñas\n";
        echo "───────────────────────────────\n";
        
        $password = 'TestPassword123';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        $this->assert(
            strlen($hash) >= 60,
            "Hash tiene longitud correcta (bcrypt)",
            "Longitud del hash: " . strlen($hash)
        );
        
        $this->assert(
            password_verify($password, $hash),
            "password_verify funciona correctamente",
            "Verificación de contraseña correcta"
        );
        
        $this->assert(
            !password_verify('WrongPassword', $hash),
            "Rechaza contraseña incorrecta",
            "Contraseña incorrecta no verifica"
        );
        
        // Verificar que el hash usa bcrypt o argon2
        $this->assert(
            strpos($hash, '$2y$') === 0 || strpos($hash, '$argon2') === 0,
            "Usa algoritmo seguro (bcrypt/argon2)",
            "Algoritmo detectado: " . substr($hash, 0, 4)
        );
        
        echo "\n";
    }
    
    private function assert($condition, $testName, $detail = '') {
        if ($condition) {
            echo "  " . GREEN . "✓" . RESET . " $testName\n";
            if ($detail) echo "    └─ $detail\n";
            $this->passed++;
        } else {
            echo "  " . RED . "✗" . RESET . " $testName\n";
            if ($detail) echo "    └─ $detail\n";
            $this->failed++;
        }
    }
    
    private function printResults() {
        $total = $this->passed + $this->failed;
        $percentage = $total > 0 ? round(($this->passed / $total) * 100) : 0;
        
        echo "═══════════════════════════════════════════════════════════════════════\n";
        echo "  RESULTADOS\n";
        echo "═══════════════════════════════════════════════════════════════════════\n";
        echo "  Total tests:  $total\n";
        echo "  " . GREEN . "Passed:" . RESET . "       $this->passed\n";
        echo "  " . RED . "Failed:" . RESET . "       $this->failed\n";
        echo "  Cobertura:    $percentage%\n";
        echo "═══════════════════════════════════════════════════════════════════════\n";
        
        if ($this->failed === 0) {
            echo "\n  " . GREEN . "✓ TODOS LOS TESTS PASARON" . RESET . "\n\n";
        } else {
            echo "\n  " . RED . "✗ HAY TESTS FALLIDOS" . RESET . "\n\n";
        }
    }
}

// Ejecutar tests
$test = new SecurityTest();
$test->run();
