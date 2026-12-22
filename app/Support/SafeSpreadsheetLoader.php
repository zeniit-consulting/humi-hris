<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use ZipArchive;

class SafeSpreadsheetLoader
{
    /**
     * Load a spreadsheet file safely on servers with strict open_basedir restrictions.
     * Normalizes leading-slash OOXML relationship targets (e.g. Target="/xl/tables/table1.xml")
     * that cause PhpSpreadsheet's File::realpath() to call file_exists() on root-relative paths.
     */
    public static function load(string $path, bool $readDataOnly = false): Spreadsheet
    {
        $tempPath = self::createNormalizedCopy($path);
        $targetPath = $tempPath ?? $path;

        try {
            $reader = IOFactory::createReaderForFile($targetPath);
            if ($readDataOnly && method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }

            return $reader->load($targetPath);
        } finally {
            if ($tempPath !== null && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    private static function createNormalizedCopy(string $path): ?string
    {
        if (! class_exists(ZipArchive::class) || ! is_file($path)) {
            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return null;
        }

        $patches = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || ! str_ends_with(strtolower($name), '.rels')) {
                continue;
            }

            $content = $zip->getFromIndex($i);
            if (! is_string($content) || ! str_contains($content, 'Target="/')) {
                continue;
            }

            $dir = dirname($name);
            $depth = ($dir === '.' || $dir === '') ? 0 : substr_count($dir, '/');
            $prefix = $depth > 0 ? str_repeat('../', $depth) : '';

            $updated = preg_replace(
                '/Target="\/([^"]+)"/',
                'Target="'.$prefix.'$1"',
                $content,
            );

            // Handle targets inside xl/_rels/* or xl/worksheets/_rels/* relative to the parent part directory.
            if ($updated !== null && str_contains($name, '/_rels/')) {
                $partDir = dirname(dirname($name));
                if ($partDir !== '.' && $partDir !== '') {
                    $partDepth = substr_count($partDir, '/') + 1;
                    $updated = preg_replace_callback(
                        '/Target="\/([^"]+)"/',
                        function (array $matches) use ($partDir, $partDepth): string {
                            $target = $matches[1];
                            if (str_starts_with($target, $partDir.'/')) {
                                return 'Target="'.substr($target, strlen($partDir) + 1).'"';
                            }

                            return 'Target="'.str_repeat('../', $partDepth).$target.'"';
                        },
                        $content,
                    );
                }
            }

            if ($updated !== null && $updated !== $content) {
                $patches[$name] = $updated;
            }
        }

        $zip->close();

        if ($patches === []) {
            return null;
        }

        $tempDir = is_writable(dirname($path)) ? dirname($path) : '/tmp';
        $tempPath = tempnam($tempDir, 'humi_xlsx_');
        if ($tempPath === false || ! @copy($path, $tempPath)) {
            return null;
        }

        $writeZip = new ZipArchive;
        if ($writeZip->open($tempPath) !== true) {
            @unlink($tempPath);

            return null;
        }

        foreach ($patches as $entryName => $newContent) {
            $writeZip->addFromString($entryName, $newContent);
        }

        $writeZip->close();

        return $tempPath;
    }
}
