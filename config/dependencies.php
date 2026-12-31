<?php
/**
 * Carregador central de bibliotecas PHP de terceiros.
 * As rotas do projeto devem depender deste arquivo, nunca de caminhos relativos
 * para as pastas internas de cada biblioteca.
 */

$composerAutoload = dirname(__DIR__) . '/gestao/vendor/autoload.php';
$legacyComposerAutoload = dirname(__DIR__) . '/gestao/vendor2/autoload.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} elseif (is_file($legacyComposerAutoload)) {
    require_once $legacyComposerAutoload;
} else {
    throw new RuntimeException('Autocarregador Composer não encontrado. Verifique gestao/vendor/autoload.php.');
}

if (!function_exists('app_load_fpdf')) {
    /** Carrega a cópia única do FPDF (1.82) usada pela aplicação. */
    function app_load_fpdf(): void
    {
        if (class_exists('FPDF', false)) {
            return;
        }

        $fpdfPath = dirname(__DIR__) . '/checklist/fpdf/fpdf.php';
        if (!is_file($fpdfPath)) {
            throw new RuntimeException('Biblioteca FPDF não encontrada em checklist/fpdf/fpdf.php.');
        }

        require_once $fpdfPath;
    }
}


if (!function_exists('app_load_phpmailer')) {
    /** Carrega o PHPMailer namespaced (versão moderna) usado pelos formulários atuais. */
    function app_load_phpmailer(): void
    {
        $base = dirname(__DIR__) . '/gestao/email/phpmailer/src/';
        foreach (['Exception.php', 'PHPMailer.php', 'SMTP.php'] as $file) {
            $path = $base . $file;
            if (!is_file($path)) {
                throw new RuntimeException('Arquivo do PHPMailer não encontrado: ' . $path);
            }
            require_once $path;
        }
    }
}

if (!function_exists('app_load_phpmailer_legacy')) {
    /** Carrega a API global legada, mantida para os módulos antigos de e-mail. */
    function app_load_phpmailer_legacy(): void
    {
        $path = dirname(__DIR__) . '/gestao/email/phpmailer/class.phpmailer.php';
        if (!is_file($path)) {
            throw new RuntimeException('Biblioteca PHPMailer legada não encontrada: ' . $path);
        }
        $pluginDirectory = dirname($path);
        set_include_path($pluginDirectory . PATH_SEPARATOR . get_include_path());
        require_once $path;
    }
}
