@extends('layouts.app')

@section('title', 'Paramètres')
@section('page-title', 'Paramètres de l\'entreprise')

@section('content')
    <div class="card" style="max-width:720px;">
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label class="form-label">Nom de l'entreprise</label>
                <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $settings->company_name) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Logo</label>
                @if($settings->logo_path)
                    <img src="{{ asset('storage/'.$settings->logo_path) }}" style="width:60px;height:60px;object-fit:cover;border-radius:10px;margin-bottom:10px;">
                @endif
                <input type="file" name="logo" class="form-control" accept="image/*">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Domaine</label>
                    <input type="text" name="domain" class="form-control" value="{{ old('domain', $settings->domain) }}" placeholder="erp.solutions-digital.net">
                </div>
                <div class="form-group">
                    <label class="form-label">WhatsApp</label>
                    <input type="text" name="whatsapp" class="form-control" value="{{ old('whatsapp', $settings->whatsapp) }}">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $settings->email) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Devise</label>
                    <input type="text" name="currency" class="form-control" value="{{ old('currency', $settings->currency) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Frais de livraison par défaut</label>
                    <input type="number" step="0.01" name="default_delivery_fee" class="form-control" value="{{ old('default_delivery_fee', $settings->default_delivery_fee) }}">
                </div>
            </div>

            <div class="card-subtitle mb-3 mt-3">Référencement SEO (landing pages)</div>
            <div class="form-group">
                <label class="form-label">Titre SEO par défaut</label>
                <input type="text" name="seo_title" class="form-control" value="{{ old('seo_title', $settings->seo_title) }}">
            </div>
            <div class="form-group">
                <label class="form-label">Description SEO par défaut</label>
                <textarea name="seo_description" class="form-control">{{ old('seo_description', $settings->seo_description) }}</textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Mots-clés SEO</label>
                <input type="text" name="seo_keywords" class="form-control" value="{{ old('seo_keywords', $settings->seo_keywords) }}">
            </div>

            <button type="submit" class="btn btn-primary mt-3">Enregistrer</button>
        </form>
    </div>
@endsection
