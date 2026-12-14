<?php

declare(strict_types=1);

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\LabelAlignment;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class QrService
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? dirname(__DIR__, 2) . '/public/storage/qr';
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0775, true);
        }
    }

    public function generateForAsset(string $codigo, string $labelText = ''): array
    {
        $cleanCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', mb_strtoupper(trim($codigo)));
        $fileName = $cleanCode . '.png';
        $fullPath = $this->storageDir . '/' . $fileName;
        $relativePath = 'storage/qr/' . $fileName;

        $builder = Builder::create()
            ->writer(new PngWriter())
            ->writerOptions([])
            ->data($codigo)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::High)
            ->size(320)
            ->margin(12)
            ->roundBlockSizeMode(RoundBlockSizeMode::Margin);

        if ($labelText !== '') {
            $builder->labelText($labelText)
                ->labelAlignment(LabelAlignment::Center);
        }

        $result = $builder->build();
        $result->saveToFile($fullPath);

        return [
            'qr_contenido' => $codigo,
            'qr_imagen_path' => $relativePath,
            'full_path' => $fullPath,
            'data_uri' => $result->getDataUri(),
        ];
    }

    public function getDataUri(string $codigo): string
    {
        $cleanCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', mb_strtoupper(trim($codigo)));
        $fullPath = $this->storageDir . '/' . $cleanCode . '.png';

        if (file_exists($fullPath)) {
            $bytes = file_get_contents($fullPath);
            if ($bytes !== false) {
                return 'data:image/png;base64,' . base64_encode($bytes);
            }
        }

        $generated = $this->generateForAsset($codigo, $codigo);
        return $generated['data_uri'];
    }

    public function getBinaryPng(string $codigo): string
    {
        $cleanCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', mb_strtoupper(trim($codigo)));
        $fullPath = $this->storageDir . '/' . $cleanCode . '.png';

        if (!file_exists($fullPath)) {
            $this->generateForAsset($codigo, $codigo);
        }

        return (string) file_get_contents($fullPath);
    }

    public function deleteQrFile(string $codigo): void
    {
        $cleanCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', mb_strtoupper(trim($codigo)));
        $fullPath = $this->storageDir . '/' . $cleanCode . '.png';
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
    }
}
