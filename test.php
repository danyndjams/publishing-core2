<?php
// test.php - Test complet de l'activation

echo "<pre>";
echo "=== TEST D'ACTIVATION DU PLUGIN ===\n\n";

// 1. Définir la constante
if (!defined('RAPHA_PUBLISHING_PATH')) {
    define('RAPHA_PUBLISHING_PATH', __DIR__ . '/');
    echo "✅ Constante définie\n";
}

// 2. Charger l'autoloader
require_once 'src/Support/Autoloader.php';
echo "✅ Autoloader chargé\n";

// 3. Charger le bootstrap
try {
    require_once 'bootstrap.php';
    echo "✅ Bootstrap chargé\n";
} catch (Exception $e) {
    echo "❌ Erreur bootstrap : " . $e->getMessage() . "\n";
    echo "   Fichier : " . $e->getFile() . "\n";
    echo "   Ligne : " . $e->getLine() . "\n";
}

// 4. Vérifier les modules chargés
echo "\n=== MODULES CHARGÉS ===\n";
try {
    $container = new RaphaPublishing\Container\Container();
    $kernel = new RaphaPublishing\Kernel\Kernel($container);
    $kernel->boot();
    
    $moduleManager = $container->get(RaphaPublishing\Module\ModuleManager::class);
    $modules = $moduleManager->getActiveModules();
    
    if (empty($modules)) {
        echo "❌ Aucun module chargé\n";
    } else {
        foreach ($modules as $name => $config) {
            echo "✅ $name (v" . ($config['version'] ?? '1.0.0') . ")\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    echo "   Fichier : " . $e->getFile() . "\n";
    echo "   Ligne : " . $e->getLine() . "\n";
}

echo "\n=== FIN DU TEST ===\n";
echo "</pre>";