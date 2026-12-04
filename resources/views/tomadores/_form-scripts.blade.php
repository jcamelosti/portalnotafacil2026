{{--
    Scripts dos formulários de endereço (tomador nacional e empresa). jQuery e select2 já vêm do layout:
    não recarregar aqui (recarregar o jQuery apaga plugins já registrados).
    Parâmetros: $ufSiglas (sigla => id da UF); $cidadesComEndpoint (true = só municípios com endpoint de emissão).
--}}
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-masker/1.2.0/vanilla-masker.min.js"
        integrity="sha512-RbMQw6xKGymv6bRMO4z5OxHBzzem7BPEQX7nTJC9G08A70gXdUka76Rvgey83MsSXrIEJddog0vxUKN6iTce2Q=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="{{ asset('js/fn_geral.js') }}"></script>

<script>
    (function () {
        var baseUrl = @json(url('/'));
        var ufPorSigla = @json($ufSiglas ?? []);
        var filtroCidades = @json(!empty($cidadesComEndpoint)) ? '?com_endpoint=1' : '';

        // ---------- Máscaras ----------
        function mascaraDinamica(campo, mascaras, limite) {
            if (!campo) return;
            VMasker(campo).maskPattern(mascaras[0]);
            campo.addEventListener('input', function () {
                var v = campo.value.replace(/\D/g, '');
                var m = v.length > limite ? 1 : 0;
                VMasker(campo).unMask();
                VMasker(campo).maskPattern(mascaras[m]);
                campo.value = VMasker.toPattern(v, mascaras[m]);
            }, false);
        }

        var telMask = ['(99) 9999-99999', '(99) 99999-9999'];
        mascaraDinamica(document.getElementById('phone_fixo'), telMask, 10);
        mascaraDinamica(document.getElementById('whatsapp'), telMask, 10);

        var cep = document.getElementById('cep');
        if (cep) VMasker(cep).maskPattern('99999-999');

        // ---------- UF / Cidade ----------
        var tsUf = new TomSelect('#uf_id', { create: false, maxOptions: 50 });
        var tsCidade = new TomSelect('#cidade_id', { create: false, maxOptions: 1000, sortField: { field: 'text' } });

        function carregarCidades(ufId) {
            tsCidade.clear(true);
            tsCidade.clearOptions();
            if (!ufId) return Promise.resolve();

            tsCidade.disable();
            return fetch(baseUrl + '/consultar/cidades/' + encodeURIComponent(ufId) + '/json' + filtroCidades, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (lista) {
                    tsCidade.addOptions(lista.map(function (c) { return { value: String(c.codigo), text: c.municipio }; }));
                    tsCidade.refreshOptions(false);
                })
                .catch(function () { alert('Não foi possível carregar as cidades. Verifique a conexão e tente novamente.'); })
                .finally(function () { tsCidade.enable(); });
        }

        tsUf.on('change', function (valor) { carregarCidades(valor); });

        // ---------- Busca de endereço pelo CEP (ViaCEP) ----------
        var status = document.getElementById('cep-status');
        var ultimoCep = (cep && cep.value || '').replace(/\D/g, ''); // não sobrescreve o endereço já carregado

        function setStatus(texto, cor) {
            if (!status) return;
            status.textContent = texto;
            status.className = 'mt-1 text-xs ' + (cor || 'text-gray-500');
        }

        function preencher(id, valor) {
            var el = document.getElementById(id);
            if (el && valor) el.value = valor;
        }

        function buscarCep() {
            var digitos = cep.value.replace(/\D/g, '');
            if (digitos.length !== 8 || digitos === ultimoCep) return;
            ultimoCep = digitos;
            setStatus('Buscando endereço...', 'text-gray-500');

            fetch('https://viacep.com.br/ws/' + digitos + '/json/')
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.erro) { setStatus('CEP não encontrado. Preencha o endereço manualmente.', 'text-orange-600'); return; }

                    preencher('street', d.logradouro);
                    preencher('district', d.bairro);

                    var ufId = ufPorSigla[d.uf] ? String(ufPorSigla[d.uf]) : null;
                    var selecionarCidade = function () {
                        if (!d.ibge) return;
                        if (tsCidade.options[String(d.ibge)]) {
                            tsCidade.setValue(String(d.ibge));
                        } else {
                            setStatus('Endereço encontrado, mas ' + d.localidade + '/' + d.uf + ' não está disponível para emissão. Selecione o município.', 'text-orange-600');
                        }
                    };

                    // Antes de selecionar a cidade: selecionarCidade() pode trocar a mensagem por um aviso.
                    setStatus('Endereço encontrado: ' + d.localidade + '/' + d.uf, 'text-green-600');

                    if (ufId && String(tsUf.getValue()) !== ufId) {
                        tsUf.setValue(ufId, true); // silencioso: carrega as cidades aqui para depois selecionar
                        carregarCidades(ufId).then(selecionarCidade);
                    } else {
                        selecionarCidade();
                    }

                    var numero = document.getElementById('number');
                    if (numero && !numero.value) numero.focus();
                })
                .catch(function () { setStatus('Não foi possível consultar o CEP agora. Preencha o endereço manualmente.', 'text-orange-600'); });
        }

        if (cep) {
            cep.addEventListener('input', buscarCep);
            cep.addEventListener('blur', buscarCep);
        }
    })();
</script>

<style>
    /* Harmoniza o Tom Select com os campos form-input (Tailwind 1.x) */
    .ts-wrapper { margin-top: .25rem; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .55rem .75rem; border-color: #d2d6dc; min-height: 42px; font-size: .875rem; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
    .ts-wrapper.disabled .ts-control { opacity: .6; }
    .ts-dropdown { font-size: .875rem; border-radius: .375rem; }
    .ts-dropdown .active { background-color: #ebf5ff; color: #1e429f; }
</style>
