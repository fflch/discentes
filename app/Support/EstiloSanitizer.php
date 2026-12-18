<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/** Do atributo style passam as propriedades de texto, caixa e layout (nada de position, url() etc.). */
class EstiloSanitizer implements AttributeSanitizerInterface
{
    // de fora: position, inset/top/left, z-index, transform, content, url(), animações e o que mais possa tirar algo do lugar
    const PROPRIEDADES = [
        'background-color', 'color', 'opacity',
        'font-family', 'font-size', 'font-style', 'font-weight', 'font-variant', 'line-height', 'letter-spacing', 'word-spacing',
        'text-align', 'text-decoration', 'text-decoration-line', 'text-decoration-color', 'text-decoration-style', 'text-indent',
        'text-transform', 'vertical-align', 'white-space', 'word-break', 'overflow-wrap', 'hyphens',
        'width', 'height', 'min-width', 'max-width', 'min-height', 'max-height', 'aspect-ratio', 'object-fit', 'object-position',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-color', 'border-style', 'border-width',
        'border-radius', 'border-collapse', 'border-spacing', 'box-shadow', 'box-sizing', 'outline',
        'display', 'float', 'clear', 'overflow', 'overflow-x', 'overflow-y',
        'flex', 'flex-direction', 'flex-wrap', 'flex-grow', 'flex-shrink', 'flex-basis', 'justify-content', 'align-items',
        'align-self', 'align-content', 'gap', 'row-gap', 'column-gap', 'order',
        'grid-template-columns', 'grid-template-rows', 'grid-column', 'grid-row',
        'columns', 'column-count', 'column-width', 'list-style', 'list-style-type', 'list-style-position', 'caption-side', 'table-layout',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $permitidas = [];
        foreach (explode(';', $value) as $declaracao) {
            [$propriedade, $valor] = array_map('trim', explode(':', $declaracao, 2)) + [1 => ''];
            $propriedade = strtolower($propriedade);
            if (! in_array($propriedade, self::PROPRIEDADES, true) || ! preg_match('/^[\w\s#%.,"\'()-]+$/u', $valor)) {
                continue;
            }
            // única função aceita: rgb()/rgba()
            if (str_contains(preg_replace('/\brgba?\(/i', '', $valor), '(')) {
                continue;
            }
            $permitidas[] = "{$propriedade}: {$valor}";
        }

        return $permitidas ? implode('; ', $permitidas) : null;
    }
}
