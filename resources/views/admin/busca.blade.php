{{-- Filtro por texto nas linhas da tabela.admin-lista, sem diferenciar acentos nem maiúsculas --}}
<script>
  (() => {
    const busca = document.getElementById('busca-admin');
    if (!busca) return;
    const simples = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const linhas = [...document.querySelectorAll('.admin-lista tbody tr')].map(tr => [tr, simples(tr.textContent)]);
    const contador = document.getElementById('contador-admin');
    const filtrar = () => {
      const partes = simples(busca.value).split(/\s+/).filter(Boolean);
      let visiveis = 0;
      linhas.forEach(([tr, texto]) => { tr.hidden = !partes.every(p => texto.includes(p)); visiveis += !tr.hidden; });
      if (contador) contador.textContent = visiveis;
    };
    busca.addEventListener('input', filtrar);
    filtrar();
  })();
</script>
