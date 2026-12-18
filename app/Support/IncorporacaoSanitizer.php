<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Atributos que a página pode usar com mais liberdade, sem comprometer o resto do site:
 * - iframe só de serviços conhecidos de vídeo, mapa, documento e áudio, por https;
 * - id, para links internos (#secao), menos os que as telas do sistema usam;
 * - class, menos as que prendem o elemento na tela ou cobrem a página.
 */
class IncorporacaoSanitizer implements AttributeSanitizerInterface
{
    const SERVICOS = [
        'youtube.com', 'youtube-nocookie.com', 'player.vimeo.com', 'google.com', 'docs.google.com', 'drive.google.com',
        'calendar.google.com', 'open.spotify.com', 'w.soundcloud.com', 'e.usp.br', 'eaulas.usp.br', 'iptv.usp.br',
        'slideshare.net', 'datawrapper.dwcdn.net', 'flo.uri.sh', 'archive.org', 'openstreetmap.org', 'umap.openstreetmap.fr',
    ];

    /** ids das telas do site (site/*.blade.php, configuracoes/editor.blade.php) e do tema */
    const IDS_DO_SISTEMA = '/^(conteudo|leitura|edicao|editar|cancelar|titulo|slug|anexo|menu|app|copiar-endereco|endereco-copiado|skin_.*|slug-.*)$/i';

    const CLASSES_PROIBIDAS = '/(fixed|sticky|modal|offcanvas|overlay|backdrop|position-|popover|tooltip|navbar|fflch|vh-|vw-|stretched-link|retrato)/i';

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['src', 'id', 'class'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return match ($attribute) {
            'src' => $element !== 'iframe' || self::servicoConhecido($value) ? $value : null,
            'id' => preg_match('/^[A-Za-z][\w-]{0,63}$/', $value) && ! preg_match(self::IDS_DO_SISTEMA, $value) ? $value : null,
            'class' => implode(' ', array_filter(preg_split('/\s+/', trim($value)),
                fn ($c) => preg_match('/^[\w-]{1,50}$/', $c) && ! preg_match(self::CLASSES_PROIBIDAS, $c))) ?: null,
        };
    }

    private static function servicoConhecido(string $url): bool
    {
        $partes = parse_url($url);
        $host = strtolower($partes['host'] ?? '');
        if (($partes['scheme'] ?? '') !== 'https' || $host === '') {
            return false;
        }
        foreach (self::SERVICOS as $servico) {
            if ($host === $servico || str_ends_with($host, '.'.$servico)) {
                return true;
            }
        }

        return false;
    }
}
