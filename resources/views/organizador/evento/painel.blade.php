<h2>Painel</h2>
<ul>
    <li>Confirmados: {{ $evento->confirmados }}</li>
    <li>Pendentes: {{ $evento->pendentes }}</li>
    <li>Check-ins: {{ $evento->checkins }}</li>
    <li>Vagas disponíveis: {{ $evento->vagasDisponiveis() }}</li>
    <li>Receita: R$ {{ $evento->receitaFormatada() }}</li>
    <li>Estornados: {{ $evento->estornados }}</li>
</ul>
