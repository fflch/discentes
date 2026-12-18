{{-- Cartão "Foto" das configurações: arquivo ou webcam, com prévia antes de salvar --}}
<style>
  .foto { display: flex; flex-wrap: wrap; align-items: center; gap: 1.5rem; }
  .foto .previa { flex: 0 0 9rem; width: 9rem; height: 9rem; }
  .foto .iniciais, .foto canvas, .foto video { display: grid; place-items: center; width: 100%; height: 100%; border-radius: 50%; object-fit: cover; background: var(--fflch-blue, #062b6f); color: #fff; font-size: 2.75rem; font-weight: 600; }
  .foto video { transform: scaleX(-1); } /* como um espelho; a foto salva sai do lado certo */
  .foto .opcoes { flex: 1 1 16rem; }
  .foto .botoes { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: .75rem; }
  .foto [hidden] { display: none !important; }
</style>

<div class="card mb-4">
  @empty ($passo) <h2 class="card-header h5 mb-0">Foto</h2> @endempty
  <div class="card-body foto" id="foto">
    <div class="previa">
      <div data-ver="atual" style="height: 100%">@include('partials.bolinha', ['nome' => $site->nome, 'foto' => $site->foto])</div>
      <video data-ver="camera" playsinline muted hidden></video>
      <canvas data-ver="nova" width="480" height="480" role="img" aria-label="Prévia da nova foto" hidden></canvas>
    </div>
    <div class="opcoes">
      <div class="botoes" data-ver="atual">
        {{-- sem foto é o padrão; a opção em uso fica destacada --}}
        <button class="btn {{ $site->foto ? 'btn-outline-primary' : 'btn-primary' }}" form="foto-remover">@unless ($site->foto)<i class="fas fa-check"></i> @endunless{{ 'Não usar foto' }}</button>
        <button type="button" class="btn btn-outline-primary" id="foto-camera" hidden>Tirar foto</button>
        <button type="button" class="btn btn-outline-primary" id="foto-escolher">{{ $site->foto ? 'Enviar outra foto' : 'Enviar foto' }}</button>
      </div>
      <div class="botoes" data-ver="camera" hidden>
        <button type="button" class="btn btn-primary" id="foto-tirar">Tirar agora</button>
        <button type="button" class="btn btn-outline-secondary foto-cancelar">Cancelar</button>
      </div>
      <form class="botoes" data-ver="nova" method="post" action="{{ route('configuracoes.foto') }}" enctype="multipart/form-data" hidden>
        @csrf @method('put')
        @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
        <input type="file" name="foto" id="foto-arquivo" hidden>
        <button class="btn btn-primary">{{ isset($passo) ? 'Salvar e continuar' : 'Salvar foto' }}</button>
        <button type="button" class="btn btn-outline-secondary foto-cancelar">Cancelar</button>
      </form>
      <p class="text-danger" id="foto-erro" role="alert" hidden></p>
      <small class="text-muted">A foto aparece na lista de alunos da página inicial do portal e no seu site, abertas a todos. Sem foto, a lista mostra as iniciais do seu nome.</small>
    </div>
    <input type="file" id="foto-original" accept="image/*" aria-label="Escolher foto" hidden>
  </div>
</div>
<form id="foto-remover" method="post" action="{{ route('configuracoes.foto') }}" @if ($site->foto) onsubmit="return confirm('Deixar de usar a foto? Ela será apagada.')" @endif>
  @csrf @method('delete')
  @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
</form>

<script>
  (() => {
    const id = n => document.getElementById('foto-' + n);
    const raiz = document.getElementById('foto');
    const video = raiz.querySelector('video');
    const tela = raiz.querySelector('canvas');
    let camera = null, pedido = 0;

    const desligar = () => {
      pedido++; // invalida uma câmera que ainda esteja abrindo
      camera?.getTracks().forEach(t => t.stop());
      camera = video.srcObject = null;
    };
    const mostrar = (estado, erro = '') => {
      if (estado !== 'camera') desligar();
      raiz.querySelectorAll('[data-ver]').forEach(el => el.hidden = el.dataset.ver !== estado);
      id('erro').textContent = erro;
      id('erro').hidden = !erro;
    };

    // Recorta o maior quadrado, um pouco acima do meio (onde costuma estar o rosto), e reduz.
    // Redesenhar também descarta os dados do arquivo original, como o local onde foi tirado.
    const usar = (origem, largura, altura) => {
      const lado = Math.min(largura, altura);
      const c = tela.getContext('2d');
      c.fillStyle = '#fff';
      c.fillRect(0, 0, tela.width, tela.height);
      c.drawImage(origem, (largura - lado) / 2, (altura - lado) / 4, lado, lado, 0, 0, tela.width, tela.height);
      tela.toBlob(blob => {
        const dados = new DataTransfer();
        dados.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
        id('arquivo').files = dados.files;
        mostrar('nova');
      }, 'image/jpeg', .88);
    };

    id('escolher').addEventListener('click', () => id('original').click());
    id('original').addEventListener('change', e => {
      const arquivo = e.target.files[0];
      e.target.value = ''; // permite escolher o mesmo arquivo de novo
      if (!arquivo) return;
      const imagem = new Image();
      const url = URL.createObjectURL(arquivo);
      imagem.onload = () => { usar(imagem, imagem.naturalWidth, imagem.naturalHeight); URL.revokeObjectURL(url); };
      imagem.onerror = () => { mostrar('atual', 'Não foi possível abrir este arquivo. Escolha uma imagem jpg, png ou webp.'); URL.revokeObjectURL(url); };
      imagem.src = url;
    });

    // O navegador só libera a câmera em https (ou localhost)
    id('camera').hidden = !navigator.mediaDevices?.getUserMedia;
    id('camera').addEventListener('click', async () => {
      desligar();
      const este = pedido;
      try {
        const nova = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 } } });
        if (este !== pedido) return nova.getTracks().forEach(t => t.stop());
        camera = video.srcObject = nova;
        mostrar('camera');
        await video.play();
      } catch (e) {
        if (este !== pedido) return;
        mostrar('atual', e.name === 'NotAllowedError'
          ? 'O navegador não tem permissão para usar a câmera. Libere o acesso nas configurações do site ou envie uma foto.'
          : 'Não foi possível abrir a câmera. Envie uma foto.');
      }
    });
    id('tirar').addEventListener('click', () => video.videoWidth && usar(video, video.videoWidth, video.videoHeight));
    raiz.querySelectorAll('.foto-cancelar').forEach(b => b.addEventListener('click', () => mostrar('atual')));
    addEventListener('pagehide', () => mostrar('atual'));
  })();
</script>
