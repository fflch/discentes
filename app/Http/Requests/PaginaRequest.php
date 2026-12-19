<?php

namespace App\Http\Requests;

use App\Models\Pagina;
use App\Support\Idiomas;
use App\Support\PaginasProntas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaginaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rota já exige can:configurar-site
    }

    /** Sem endereço informado, usa o título: "Minha página" => minha-pagina */
    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::limit(Str::slug($this->slug ?: $this->titulo), 100, '')]);
    }

    public function rules(): array
    {
        return [
            'titulo' => 'required|string|max:150',
            'slug' => [
                'required', 'string', 'max:100', Rule::notIn($this->reservados()),
                // o mesmo endereço pode se repetir em outro idioma: /fulano/pesquisa e /fulano/en/pesquisa
                Rule::unique('paginas')->where('site_id', $this->user()->site()->id)->where('idioma', $this->idioma())->ignore($this->route('pagina')),
            ],
            // só ao criar: depois, a página fica no idioma em que nasceu
            'idioma' => ['nullable', function ($atributo, $valor, $falha) {
                if (! $this->route('pagina') && ! $this->user()->site()->temIdioma($valor ?? Idiomas::PADRAO)) {
                    $falha('Este idioma não está ligado no seu site.');
                }
            }],
            'conteudo' => 'nullable|string|max:1000000',
            'lateral' => ['nullable', Rule::in(array_keys(Pagina::LATERAIS))],
        ];
    }

    /** Idioma da página: o dela, ao editar; o do formulário, ao criar */
    public function idioma(): string
    {
        $pagina = $this->route('pagina') ? $this->user()->site()->todasAsPaginas()->find($this->route('pagina')) : null;

        return $pagina->idioma ?? (is_string($this->input('idioma')) ? $this->input('idioma') : Idiomas::PADRAO);
    }

    /**
     * Em português: os endereços das páginas prontas e os códigos dos idiomas (/fulano/en é a versão em inglês).
     * Uma página antiga que já usa um deles pode continuar com ele. Nos outros idiomas não há páginas prontas.
     */
    private function reservados(): array
    {
        if ($this->idioma() !== Idiomas::PADRAO) {
            return [];
        }
        $atual = $this->user()->site()->todasAsPaginas()->find($this->route('pagina'))?->slug;

        return array_diff([...PaginasProntas::slugs(), ...array_keys(Idiomas::TODOS)], [$atual]);
    }

    public function messages(): array
    {
        return [
            'titulo.required' => 'Informe o título da página.',
            'titulo.max' => 'O título pode ter no máximo 150 caracteres.',
            'slug.required' => 'Informe um endereço com letras ou números.',
            'slug.not_in' => 'Este endereço é usado por uma das páginas automáticas ou por um idioma do site.',
            'slug.unique' => 'Você já tem uma página com este endereço.',
            'conteudo.max' => 'O texto da página é grande demais.',
        ];
    }
}
