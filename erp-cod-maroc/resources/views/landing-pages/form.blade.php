@extends('layouts.app')

@section('title', $landingPage->exists ? 'Modifier la landing page' : 'Nouvelle landing page')
@section('page-title', $landingPage->exists ? 'Modifier la landing page' : 'Nouvelle landing page')

@section('content')
    <div class="card" style="max-width:820px;">
        @if($landingPage->exists)
            <div class="alert alert-info flex items-center justify-between">
                <span>URL publique : <strong>{{ url('/l/'.$landingPage->slug) }}</strong></span>
                <a href="{{ route('landing.show', $landingPage->slug) }}" target="_blank" class="btn btn-outline btn-sm">Voir la page</a>
            </div>
        @endif

        <form method="POST" action="{{ $landingPage->exists ? route('landing-pages.update', $landingPage) : route('landing-pages.store') }}" enctype="multipart/form-data">
            @csrf
            @if($landingPage->exists) @method('PUT') @endif

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Produit</label>
                    <select name="product_id" class="form-control" required>
                        <option value="">Sélectionner...</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" @selected(old('product_id', $landingPage->product_id) == $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Statut</label>
                    <select name="status" class="form-control">
                        <option value="active" @selected(old('status', $landingPage->status ?? 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $landingPage->status) === 'inactive')>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Titre</label>
                <input type="text" name="title" class="form-control" value="{{ old('title', $landingPage->title) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Sous-titre</label>
                <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $landingPage->subtitle) }}">
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4">{{ old('description', $landingPage->description) }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Images du produit</label>
                @if(!empty($landingPage->images))
                    <div class="lp-gallery mb-3">
                        @foreach($landingPage->images as $img)
                            <img src="{{ asset('storage/'.$img) }}" style="height:70px;object-fit:cover;">
                        @endforeach
                    </div>
                @endif
                <input type="file" name="images[]" class="form-control" accept="image/*" multiple>
                <div class="form-hint">Vous pouvez sélectionner plusieurs images. Elles s'ajoutent aux images existantes.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Avantages (un par ligne)</label>
                <textarea name="advantages_text" class="form-control" rows="4" placeholder="Livraison rapide&#10;Paiement à la livraison&#10;Garantie satisfait ou remboursé">{{ old('advantages_text', implode("\n", $landingPage->advantages ?? [])) }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Témoignages (un par ligne, format: Nom | Texte | Note sur 5)</label>
                <textarea name="testimonials_text" class="form-control" rows="4" placeholder="Fatima Z. | Produit excellent, livraison rapide ! | 5">{{ old('testimonials_text', collect($landingPage->testimonials ?? [])->map(fn($t) => ($t['name'] ?? '').' | '.($t['text'] ?? '').' | '.($t['rating'] ?? 5))->implode("\n")) }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Numéro WhatsApp (format international, ex: 212600000000)</label>
                <input type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $landingPage->whatsapp_number) }}">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Titre SEO</label>
                    <input type="text" name="seo_title" class="form-control" value="{{ old('seo_title', $landingPage->seo_title) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Description SEO</label>
                    <input type="text" name="seo_description" class="form-control" value="{{ old('seo_description', $landingPage->seo_description) }}">
                </div>
            </div>

            <div class="flex gap-3 mt-3">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="{{ route('landing-pages.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
