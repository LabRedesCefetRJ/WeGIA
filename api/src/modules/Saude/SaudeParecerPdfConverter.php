<?php

namespace api\modules\Saude;

use Dom\HTMLDocument;
use FilesystemIterator;

class SaudeParecerPdfConverter
{
    private const TEMPO_LIMITE_SEGUNDOS = 60;
    private const TAMANHO_MAXIMO_HTML = 5_000_000;

    public function converter(string $html): string
    {
        if (strlen($html) > self::TAMANHO_MAXIMO_HTML) {
            throw new \InvalidArgumentException('O conteúdo do parecer excede o tamanho permitido.', 413);
        }
        if (!$this->possuiConteudo($html)) {
            throw new \InvalidArgumentException('O conteúdo do parecer é obrigatório.', 400);
        }
        if (!function_exists('proc_open')) {
            throw new \RuntimeException('A função proc_open do PHP é necessária para gerar o PDF.', 500);
        }

        $diretorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wegia_parecer_' . bin2hex(random_bytes(16));
        if (!mkdir($diretorio, 0700)) {
            throw new \RuntimeException('Não foi possível preparar os arquivos temporários do parecer.', 500);
        }

        try {
            $arquivoHtml = $diretorio . DIRECTORY_SEPARATOR . 'parecer.html';
            if (file_put_contents($arquivoHtml, $this->documentoCompleto($html), LOCK_EX) === false) {
                throw new \RuntimeException('Não foi possível preparar o conteúdo do parecer.', 500);
            }

            $perfil = $diretorio . DIRECTORY_SEPARATOR . 'perfil';
            if (!mkdir($perfil, 0700)) {
                throw new \RuntimeException('Não foi possível preparar o perfil temporário do LibreOffice.', 500);
            }
            $perfilUri = 'file://' . str_replace('%2F', '/', rawurlencode($perfil));
            $stdout = $diretorio . DIRECTORY_SEPARATOR . 'stdout';
            $stderr = $diretorio . DIRECTORY_SEPARATOR . 'stderr';
            $processo = @proc_open(
                ['libreoffice', '--headless', '-env:UserInstallation=' . $perfilUri, '--convert-to', 'pdf:writer_pdf_Export', '--outdir', $diretorio, $arquivoHtml],
                [0 => ['file', '/dev/null', 'r'], 1 => ['file', $stdout, 'w'], 2 => ['file', $stderr, 'w']],
                $pipes,
                $diretorio,
                null,
                ['bypass_shell' => true]
            );
            if (!is_resource($processo)) {
                throw new \RuntimeException('LibreOffice não está instalado ou acessível no PATH do PHP.', 500);
            }

            $inicio = microtime(true);
            $codigoSaida = null;
            do {
                $estado = proc_get_status($processo);
                if (!$estado['running']) {
                    $codigoSaida = $estado['exitcode'];
                    break;
                }
                if (microtime(true) - $inicio >= self::TEMPO_LIMITE_SEGUNDOS) {
                    proc_terminate($processo, 9);
                    proc_close($processo);
                    throw new \RuntimeException('A geração do PDF excedeu o tempo limite do LibreOffice.', 504);
                }
                usleep(100000);
            } while (true);
            $codigoFechamento = proc_close($processo);

            $arquivoPdf = $diretorio . DIRECTORY_SEPARATOR . 'parecer.pdf';
            if (($codigoSaida !== 0 && $codigoFechamento !== 0) || !is_file($arquivoPdf)) {
                $detalhe = @file_get_contents($stderr);
                if (is_string($detalhe) && trim($detalhe) !== '') {
                    error_log('[SaudeParecerPdfConverter] Falha no LibreOffice: ' . substr(trim($detalhe), 0, 2000));
                }
                throw new \RuntimeException('Não foi possível gerar o PDF do parecer.', 500);
            }
            $pdf = file_get_contents($arquivoPdf);
            if ($pdf === false || !str_starts_with($pdf, '%PDF-')) {
                throw new \RuntimeException('O LibreOffice não retornou um PDF válido.', 500);
            }
            return $pdf;
        } finally {
            $this->removerDiretorio($diretorio);
        }
    }

    private function possuiConteudo(string $html): bool
    {
        if (trim($html) === '') {
            return false;
        }

        $documento = HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8');
        $corpo = $documento->body;
        if ($corpo === null) {
            return false;
        }

        foreach ($corpo->querySelectorAll('style, script, template') as $elemento) {
            $elemento->remove();
        }

        return preg_match('/[^\s\p{Cf}\p{Cc}]/u', $corpo->textContent) === 1;
    }

    private function documentoCompleto(string $html): string
    {
        if (preg_match('/<html\b/i', $html) === 1) {
            return $html;
        }
        return '<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
    }

    private function removerDiretorio(string $diretorio): void
    {
        if (!is_dir($diretorio)) {
            return;
        }
        foreach (new FilesystemIterator($diretorio, FilesystemIterator::SKIP_DOTS) as $arquivo) {
            if ($arquivo->isDir() && !$arquivo->isLink()) {
                $this->removerDiretorio($arquivo->getPathname());
            } else {
                @unlink($arquivo->getPathname());
            }
        }
        @rmdir($diretorio);
    }
}
