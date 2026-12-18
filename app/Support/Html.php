<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Limpa o HTML do editor (visual ou em HTML): as páginas são públicas e não podem carregar scripts nem cobrir a tela. */
class Html
{
    public static function limpar(?string $html): string
    {
        // generoso para quem edita o HTML direto; o que poderia agir fora da página fica de fora (scripts, on*, formulários, position...)
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('font', ['color', 'face'])
            ->allowElement('iframe', ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen', 'loading', 'frameborder', 'referrerpolicy'])
            ->allowAttribute('style', '*')
            ->allowAttribute('class', '*')
            ->allowAttribute('id', '*')
            ->allowAttribute('title', '*')
            ->allowAttribute('lang', '*')
            ->allowAttribute('dir', '*')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new EstiloSanitizer)
            ->withAttributeSanitizer(new IncorporacaoSanitizer)
            ->withMaxInputLength(-1);

        return trim((new HtmlSanitizer($config))->sanitize((string) $html));
    }
}
