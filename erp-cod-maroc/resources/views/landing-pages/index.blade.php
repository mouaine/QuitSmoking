@extends('layouts.app')

@section('title', 'Landing pages')
@section('page-title', 'Générateur de landing pages')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Landing pages</div>
                <div class="card-subtitle">{{ $landingPages->total() }} page(s) créée(s)</div>
            </div>
            <a href="{{ route('landing-pages.create') }}" class="btn btn-primary"><x-icon name="plus" /> Créer une landing page</a>
        </div>

        <div class="table-wrap">
            <table class="table-premium">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Produit</th>
                        <th>URL publique</th>
                        <th>Vues</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($landingPages as $lp)
                        <tr>
                            <td>{{ $lp->title }}</td>
                            <td>{{ $lp->product->name ?? '—' }}</td>
                            <td>
                                <a href="{{ route('landing.show', $lp->slug) }}" target="_blank" class="flex items-center gap-2 text-gold">
                                    <x-icon name="link" style="width:14px;height:14px" /> /l/{{ $lp->slug }}
                                </a>
                            </td>
                            <td>{{ $lp->views_count }}</td>
                            <td>
                                <span class="badge {{ $lp->status === 'active' ? 'badge-success' : 'badge-gray' }}">
                                    {{ $lp->status === 'active' ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('landing.show', $lp->slug) }}" target="_blank" class="btn btn-outline btn-sm"><x-icon name="eye" /></a>
                                    <a href="{{ route('landing-pages.edit', $lp) }}" class="btn btn-outline btn-sm"><x-icon name="edit" /></a>
                                    <form method="POST" action="{{ route('landing-pages.destroy', $lp) }}" data-confirm="Supprimer cette landing page ?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm"><x-icon name="trash" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">Aucune landing page. Créez-en une pour commencer à vendre.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $landingPages->links() }}</div>
    </div>
@endsection
