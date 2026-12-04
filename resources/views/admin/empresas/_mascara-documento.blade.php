{{-- Máscara dinâmica CPF/CNPJ para #cpf_cnpj. Requer VMasker (vanilla-masker) já carregado. --}}
<script>
    (function () {
        var campo = document.getElementById('cpf_cnpj');
        if (!campo || typeof VMasker === 'undefined') return;

        var mascaras = ['999.999.999-99', '99.999.999/9999-99'];
        function aplicar() {
            var digitos = campo.value.replace(/\D/g, '');
            var m = digitos.length > 11 ? 1 : 0;
            VMasker(campo).unMask();
            VMasker(campo).maskPattern(mascaras[m]);
            campo.value = VMasker.toPattern(digitos, mascaras[m]);
        }

        campo.addEventListener('input', aplicar, false);
        if (campo.value) aplicar();
    })();
</script>
