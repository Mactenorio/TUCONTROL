<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Symfony\Component\Process\Exception\RuntimeException as ProcessException;
use Symfony\Component\Process\Process;

class ReceiptOcr
{
    public function read(UploadedFile $file): string
    {
        $path = $file->getPathname();
        $prefix = null;

        try {
            if ($file->getMimeType() === 'application/pdf') {
                $prefix = tempnam(sys_get_temp_dir(), 'tucontrol-ocr-');
                if ($prefix === false) {
                    throw new RuntimeException('No se pudo preparar la lectura del PDF.');
                }
                $this->run(['pdftoppm', '-f', '1', '-l', '1', '-singlefile', '-scale-to', '2100', '-png', $path, $prefix], 12);
                $path = $prefix.'.png';
            } else {
                $size = @getimagesize($path);
                if (! $size || $size[0] * $size[1] > 20000000) {
                    throw new RuntimeException('Usa una foto válida de hasta 20 megapíxeles.');
                }
            }

            return mb_substr(trim($this->run(['tesseract', $path, 'stdout', '-l', 'spa+eng', '--psm', '6'], 18)), 0, 12000);
        } finally {
            if (is_string($prefix)) {
                if (is_file($prefix.'.png')) {
                    unlink($prefix.'.png');
                }
                unlink($prefix);
            }
        }
    }

    private function run(array $command, int $seconds): string
    {
        try {
            $process = new Process($command, env: ['OMP_THREAD_LIMIT' => '1'], timeout: $seconds);
            $process->run();
        } catch (ProcessException) {
            throw new RuntimeException('La lectura no pudo completarse. Prueba con una foto más clara o llena el gasto a mano.');
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException('No se pudo leer la factura. Verifica que el archivo esté completo y sea legible.');
        }

        return $process->getOutput();
    }
}
