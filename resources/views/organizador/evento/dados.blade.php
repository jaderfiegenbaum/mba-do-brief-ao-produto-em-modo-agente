<ul>
    <li>Situação: {{ $evento->situacao }}</li>
    <li>Início: {{ $evento->inicio->format('d/m/Y H:i') }}</li>
    <li>Local: {{ $evento->local }}</li>
    <li>Lotação: {{ $evento->lotacao }}</li>
    <li>Preço: R$ {{ $evento->precoFormatado() }}</li>
</ul>
