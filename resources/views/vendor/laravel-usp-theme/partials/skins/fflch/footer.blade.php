{{-- Cópia do rodapé do tema. Única mudança: "© ano FFLCH", com link para o site da FFLCH --}}
@section('skin_footer')
<!-- Footer FFLCH -->
<footer class="footer-fflch">
    <div class="fflch-footer-inner">
        <div class="fflch-footer-brand">
            <div class="fflch-footer-title">Faculdade de Filosofia, Letras e Ciências Humanas</div>
            <div>Universidade de São Paulo</div>
        </div>
        <div class="fflch-footer-meta">
            <a href="https://www.fflch.usp.br/" target="_blank" rel="noopener">© {{ now()->year }} FFLCH</a>
        </div>
    </div>
</footer>
@endsection
