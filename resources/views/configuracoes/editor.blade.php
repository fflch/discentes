{{-- Campo de texto com editor (Summernote). Uso: @include('configuracoes.editor', ['conteudo' => ...]) --}}
<div class="form-group">
  <label for="conteudo">Texto</label>
  <textarea id="conteudo" name="conteudo" class="form-control" rows="15">{{ old('conteudo', $conteudo) }}</textarea>
  <input type="file" id="anexo" accept=".{{ implode(',.', App\Http\Controllers\ArquivoController::EXTENSOES) }}" aria-label="Escolher arquivo" hidden>
  <input type="file" id="anexo-imagem" accept="image/jpeg,image/png,image/gif,image/webp" aria-label="Escolher imagem" hidden>
  <small class="text-muted">Para colocar PDF, Word, planilha ou outro documento, use "Anexar arquivo" (até 50 MB); para fotos, o botão de imagem (até 10 MB).
    Em "Meus arquivos" você reaproveita o que já enviou. Também dá para arrastar os arquivos para o texto. O botão "HTML" mostra o código da página.</small>
</div>

{{-- O que está no texto agora: muda enquanto a pessoa edita --}}
<div class="anexos-pagina mb-3" id="anexos-pagina" hidden>
  <h2 class="h6 mb-2">Imagens e arquivos nesta página</h2>
  <ul class="list-unstyled mb-0" id="anexos-lista"></ul>
</div>

{{-- Escolher um que já foi enviado ou enviar outro --}}
<div class="modal fade" id="meus-arquivos" tabindex="-1" role="dialog" aria-labelledby="meus-arquivos-titulo" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5" id="meus-arquivos-titulo">Meus arquivos</h2>
        <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="d-flex flex-wrap mb-3" style="gap: .5rem">
          <button type="button" class="btn btn-sm btn-outline-primary" data-enviar="#anexo-imagem"><i class="fas fa-image"></i> Enviar imagem</button>
          <button type="button" class="btn btn-sm btn-outline-primary" data-enviar="#anexo"><i class="fas fa-paperclip"></i> Enviar arquivo</button>
        </div>
        <p class="text-muted small">Clique em um item para colocá-lo no texto, onde estava o cursor.</p>
        <div id="meus-arquivos-lista" class="galeria"><p class="text-muted">Carregando...</p></div>
      </div>
    </div>
  </div>
</div>

@section('styles')
@parent
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs4.min.css">
<style>
  .anexos-pagina { padding: .75rem 1rem; border: 1px solid var(--fflch-line, #e4e2dd); border-radius: .6rem; }
  .anexos-pagina li { display: flex; align-items: center; gap: .6rem; padding: .25rem 0; min-width: 0; }
  .anexos-pagina img, .galeria img { width: 2.5rem; height: 2.5rem; object-fit: cover; border-radius: .3rem; flex: 0 0 auto; background: #eee; }
  .anexos-pagina .icone, .galeria .icone { width: 2.5rem; text-align: center; color: var(--fflch-muted, #5f6368); flex: 0 0 auto; }
  .anexos-pagina .nome, .galeria .nome { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .galeria { display: grid; grid-template-columns: repeat(auto-fill, minmax(12rem, 1fr)); gap: .5rem; }
  .galeria button { display: flex; align-items: center; gap: .6rem; width: 100%; padding: .4rem; text-align: left; background: #fff; border: 1px solid var(--fflch-line, #e4e2dd); border-radius: .5rem; min-width: 0; }
  .galeria button:hover, .galeria button:focus { border-color: var(--fflch-blue); }
  .galeria .sub, .anexos-pagina .sub { display: block; font-size: .8rem; color: var(--fflch-muted, #5f6368); }
</style>
@endsection

@section('javascripts_bottom')
@parent
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/lang/summernote-pt-BR.min.js"></script>
<script>
  const enviar = (url, campo, arquivo) => {
    const dados = new FormData();
    dados.append(campo, arquivo);
    return $.ajax({
      url, data: dados, method: 'POST', processData: false, contentType: false,
      headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content'), 'Accept': 'application/json' },
    }).fail(x => alert(x.status === 413 ? 'O arquivo é grande demais.' : x.responseJSON?.message || 'Não foi possível enviar o arquivo.'));
  };
  // Põe no texto, onde estava o cursor, um link com o nome do arquivo
  const anexar = arquivo => enviar(@json(route('arquivos.store', [], false)), 'arquivo', arquivo).done(r => {
    const link = document.createElement('a');
    link.href = r.url;
    link.textContent = r.nome;
    $('#conteudo').summernote('restoreRange');
    $('#conteudo').summernote('insertNode', link);
  });
  // restaurar: volta ao cursor guardado antes de abrir uma janela; arrastando a imagem o lugar já é o certo
  const colocarImagem = (imagem, restaurar = true) => enviar(@json(route('imagens.store', [], false)), 'imagem', imagem).done(r => {
    if (restaurar) $('#conteudo').summernote('restoreRange');
    $('#conteudo').summernote('insertImage', r.url, img => img.attr('alt', ''));
  });
  $('#anexo').on('change', function () { if (this.files[0]) { $('#meus-arquivos').modal('hide'); anexar(this.files[0]); } this.value = ''; });
  $('#anexo-imagem').on('change', function () { if (this.files[0]) { $('#meus-arquivos').modal('hide'); colocarImagem(this.files[0]); } this.value = ''; });

  // Imagens e arquivos já enviados, para escolher e para dar nome aos que estão no texto
  let meus = null;
  const carregarMeus = () => $.getJSON(@json(route('arquivos.index', [], false))).done(lista => { meus = lista; mostrarAnexos(); });
  const nomeDe = (url, tipo) => meus?.find(m => m.url === url)?.nome || (tipo === 'imagem' ? 'Imagem' : 'Arquivo');
  const item = (m, sub) => {
    const linha = document.createElement('span');
    linha.className = 'd-flex align-items-center';
    linha.style.cssText = 'gap: .6rem; min-width: 0';
    if (m.tipo === 'imagem') linha.append(Object.assign(document.createElement('img'), { src: m.url, alt: '', loading: 'lazy' }));
    else linha.append(Object.assign(document.createElement('span'), { className: 'icone', innerHTML: '<i class="fas fa-file-alt"></i>' }));
    const texto = Object.assign(document.createElement('span'), { className: 'nome' });
    texto.append(document.createTextNode(m.nome || (m.tipo === 'imagem' ? 'Imagem sem nome' : 'Arquivo')));
    if (sub) texto.append(Object.assign(document.createElement('span'), { className: 'sub', textContent: sub }));
    linha.append(texto);
    return linha;
  };
  $('#meus-arquivos').on('show.bs.modal', () => {
    const lista = document.getElementById('meus-arquivos-lista');
    $.getJSON(@json(route('arquivos.index', [], false))).done(itens => {
      meus = itens;
      lista.innerHTML = itens.length ? '' : '<p class="text-muted">Você ainda não enviou nenhuma imagem ou arquivo.</p>';
      for (const m of itens) {
        const botao = Object.assign(document.createElement('button'), { type: 'button' });
        botao.append(item(m, [m.data, m.paginas.length ? 'em ' + m.paginas.map(p => p.titulo).join(', ') : 'em nenhuma página'].join(' · ')));
        botao.addEventListener('click', () => {
          $('#meus-arquivos').modal('hide');
          $('#conteudo').summernote('restoreRange');
          if (m.tipo === 'imagem') {
            $('#conteudo').summernote('insertImage', m.url, img => img.attr('alt', ''));
          } else {
            $('#conteudo').summernote('insertNode', Object.assign(document.createElement('a'), { href: m.url, textContent: m.nome }));
          }
        });
        lista.append(botao);
      }
    });
  });
  $('#meus-arquivos [data-enviar]').on('click', function () { $(this.dataset.enviar).click(); });

  // Lista abaixo do editor o que o texto tem agora, achado pelos endereços /imagens/... e /arquivos/...
  const mostrarAnexos = () => {
    const html = $('#conteudo').summernote('code') || '';
    const achados = new Map();
    for (const [url, tipo] of html.matchAll(/\/(imagens|arquivos)\/[0-9a-f-]{36}/gi)) {
      achados.set(url, tipo === 'imagens' ? 'imagem' : 'arquivo');
    }
    const lista = document.getElementById('anexos-lista');
    lista.innerHTML = '';
    for (const [url, tipo] of achados) {
      const li = document.createElement('li');
      const link = Object.assign(document.createElement('a'), { href: url, target: '_blank', rel: 'noopener' });
      link.append(item({ url, tipo, nome: nomeDe(url, tipo) }, location.origin + url));
      li.append(link);
      lista.append(li);
    }
    document.getElementById('anexos-pagina').hidden = achados.size === 0;
  };

  $('#conteudo').summernote({
    lang: 'pt-BR',
    height: 400,
    toolbar: [
      ['estilo', ['style']],
      ['fonte', ['bold', 'italic', 'underline', 'clear']],
      ['cor', ['color']],
      ['paragrafo', ['ul', 'ol', 'paragraph']],
      ['inserir', ['link', 'picture', 'anexo', 'meus', 'table', 'hr']],
      ['ver', ['undo', 'redo', 'fullscreen', 'html']],
    ],
    buttons: {
      anexo: () => $.summernote.ui.button({
        contents: '<i class="fas fa-paperclip"></i> Anexar arquivo',
        click: () => { $('#conteudo').summernote('saveRange'); $('#anexo').click(); },
      }).render(),
      meus: () => $.summernote.ui.button({
        contents: '<i class="fas fa-folder-open"></i> Meus arquivos',
        tooltip: 'Usar uma imagem ou arquivo que você já enviou',
        click: () => { $('#conteudo').summernote('saveRange'); $('#meus-arquivos').modal('show'); },
      }).render(),
      // o mesmo que o botão "codeview" do Summernote, com nome que se entende
      html: ctx => $.summernote.ui.button({
        className: 'btn-codeview note-codeview-keep',
        contents: '<i class="fas fa-code"></i> HTML',
        tooltip: 'Editar o código HTML da página. Scripts e o que pudesse afetar o resto do site são retirados ao salvar.',
        click: () => ctx.invoke('codeview.toggle'),
      }).render(),
    },
    callbacks: {
      onInit: () => carregarMeus(),
      onChange: () => mostrarAnexos(),
      onChangeCodeview: () => mostrarAnexos(),
      onImageUpload: function (arquivos) {
        for (const arquivo of arquivos) {
          if (!arquivo.type.startsWith('image/')) { anexar(arquivo); continue; }
          colocarImagem(arquivo, false);
        }
      },
    },
  });
</script>
@endsection
