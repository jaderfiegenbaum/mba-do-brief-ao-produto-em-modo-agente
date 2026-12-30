@csrf
<label>Nome <input name="nome" value="{{ old('nome', $evento?->nome) }}" required maxlength="150"></label>
<label>Início <input type="datetime-local" name="inicio" value="{{ old('inicio', $evento?->inicio->format('Y-m-d\TH:i')) }}" required></label>
<label>Local <input name="local" value="{{ old('local', $evento?->local) }}" required maxlength="150"></label>
<label>Lotação <input type="number" name="lotacao" value="{{ old('lotacao', $evento?->lotacao) }}" required min="1" max="100000"></label>
<label>Preço em reais <input name="preco" value="{{ old('preco', $evento?->precoFormatado()) }}" required inputmode="decimal" placeholder="100,00"></label>
