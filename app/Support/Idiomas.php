<?php

namespace App\Support;

/**
 * Idiomas em que o aluno pode ter o site, além do português, que é sempre o principal.
 * A chave é o código que vai no endereço (/fulano/en/...) e no <html lang>.
 * Cada idioma tem as próprias páginas, menu, blocos e página inicial; foto, endereço e cores são os mesmos.
 * As páginas automáticas existem só em português: o Lattes e os sistemas da USP não têm tradução completa.
 * Os mesmos idiomas do sistema dos docentes; as sugestões de páginas são as de quem faz pesquisa na pós ou na IC.
 */
class Idiomas
{
    /** O idioma principal: as páginas e o menu que já existiam são dele */
    const PADRAO = 'pt';

    // os idiomas com curso de Letras na FFLCH (Modernas e Orientais), nessa ordem; latim e grego ficam de fora.
    // Para acrescentar um, basta pôr aqui e desenhar a bandeira (ou deixar a sigla) em partials/bandeira.blade.php
    const TODOS = [
        // Letras Modernas
        'en' => ['nome' => 'English', 'pt' => 'inglês',
            'sugestoes' => ['About me', 'Research', 'Publications', 'Presentations', 'Projects', 'Contact']],
        'es' => ['nome' => 'Español', 'pt' => 'espanhol',
            'sugestoes' => ['Sobre mí', 'Investigación', 'Publicaciones', 'Presentaciones', 'Proyectos', 'Contacto']],
        'fr' => ['nome' => 'Français', 'pt' => 'francês',
            'sugestoes' => ['À propos', 'Recherche', 'Publications', 'Communications', 'Projets', 'Contact']],
        'de' => ['nome' => 'Deutsch', 'pt' => 'alemão',
            'sugestoes' => ['Über mich', 'Forschung', 'Publikationen', 'Vorträge', 'Projekte', 'Kontakt']],
        'it' => ['nome' => 'Italiano', 'pt' => 'italiano',
            'sugestoes' => ['Chi sono', 'Ricerca', 'Pubblicazioni', 'Presentazioni', 'Progetti', 'Contatti']],
        // Letras Orientais
        'ru' => ['nome' => 'Русский', 'pt' => 'russo',
            'sugestoes' => ['Обо мне', 'Исследования', 'Публикации', 'Доклады', 'Проекты', 'Контакты']],
        'zh' => ['nome' => '中文', 'pt' => 'chinês',
            'sugestoes' => ['关于我', '研究', '出版物', '学术报告', '项目', '联系方式']],
        'ja' => ['nome' => '日本語', 'pt' => 'japonês',
            'sugestoes' => ['自己紹介', '研究', '業績', '発表', 'プロジェクト', '連絡先']],
        'ko' => ['nome' => '한국어', 'pt' => 'coreano',
            'sugestoes' => ['소개', '연구', '출판물', '발표', '프로젝트', '연락처']],
        'ar' => ['nome' => 'العربية', 'pt' => 'árabe',
            'sugestoes' => ['نبذة عني', 'البحث', 'المنشورات', 'العروض', 'المشاريع', 'اتصل بنا']],
        'hy' => ['nome' => 'Հայերեն', 'pt' => 'armênio',
            'sugestoes' => ['Իմ մասին', 'Հետազոտություն', 'Հրապարակումներ', 'Զեկուցումներ', 'Նախագծեր', 'Կապ']],
        'he' => ['nome' => 'עברית', 'pt' => 'hebraico',
            'sugestoes' => ['אודותיי', 'מחקר', 'פרסומים', 'הרצאות', 'פרויקטים', 'יצירת קשר']],
    ];

    /** Escritas sem letras latinas: o endereço da página não sai do título e precisa ser escrito */
    const SEM_LATINAS = ['ru', 'zh', 'ja', 'ko', 'ar', 'hy', 'he'];

    /** Escritos da direita para a esquerda: o texto das páginas e dos blocos vira para esse lado */
    const DIREITA_PARA_ESQUERDA = ['ar', 'he'];

    /** Nome do idioma nele mesmo, como o visitante o reconhece */
    public static function nome(string $codigo): string
    {
        return $codigo === self::PADRAO ? 'Português' : self::TODOS[$codigo]['nome'];
    }
}
