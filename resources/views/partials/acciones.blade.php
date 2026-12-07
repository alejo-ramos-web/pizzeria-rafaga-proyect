<a class="btn btn-sm btn-outline-secondary" href="{{ $editar }}">Editar</a>
<form method="POST" action="{{ $borrar }}" class="d-inline" onsubmit="return confirm('¿Eliminar «{{ $nombre }}»?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-secondary" title="Eliminar"><i class="bi bi-trash"></i><span class="visually-hidden">Eliminar</span></button></form>
