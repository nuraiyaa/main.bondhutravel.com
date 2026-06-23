<?php
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('admin'));
foreach ($files as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        if (strpos($content, 'rooms') !== false || strpos($content, 'resorts') !== false) {
            echo $file->getPathname() . "\n";
        }
    }
}
?>
