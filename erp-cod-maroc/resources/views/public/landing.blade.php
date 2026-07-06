<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $landingPage->seo_title ?: $landingPage->title }}</title>
    <meta name="description" content="{{ $landingPage->seo_description ?: $landingPage->subtitle }}">
    <link rel="stylesheet" href="{{ asset('css/app-premium.css') }}">
</head>
<body class="lp-body">

    <section class="lp-hero">
        <h1>{{ $landingPage->title }}</h1>
        @if($landingPage->subtitle)
            <p class="sub">{{ $landingPage->subtitle }}</p>
        @endif
    </section>

    <div class="lp-container">

        @if(session('success'))
            <div class="alert alert-success mb-6">{{ session('success') }}</div>
        @endif

        @if(!empty($landingPage->images))
            <div class="lp-gallery">
                @foreach($landingPage->images as $img)
                    <img src="{{ asset('storage/'.$img) }}" alt="{{ $landingPage->title }}">
                @endforeach
            </div>
        @endif

        <div class="lp-price-box">
            @if($landingPage->product->promo_price)
                <span class="lp-price-old">{{ number_format($landingPage->product->price, 2) }} {{ $settings->currency }}</span>
                <span class="lp-price-new">{{ number_format($landingPage->product->promo_price, 2) }} {{ $settings->currency }}</span>
            @else
                <span class="lp-price-new">{{ number_format($landingPage->product->price, 2) }} {{ $settings->currency }}</span>
            @endif
        </div>

        @if($landingPage->description)
            <div class="lp-section">
                <p style="text-align:center;color:var(--text-muted);max-width:700px;margin:0 auto;">{{ $landingPage->description }}</p>
            </div>
        @endif

        @if(!empty($landingPage->advantages))
            <div class="lp-section">
                <h2>Pourquoi choisir ce produit ?</h2>
                <div class="lp-advantages">
                    @foreach($landingPage->advantages as $advantage)
                        <div class="lp-advantage flex items-center gap-3">
                            <x-icon name="check" style="color:var(--gold);width:20px;height:20px;flex-shrink:0;" /> {{ $advantage }}
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(!empty($landingPage->testimonials))
            <div class="lp-section">
                <h2>Ce que disent nos clients</h2>
                <div class="lp-testimonials">
                    @foreach($landingPage->testimonials as $testimonial)
                        <div class="lp-testimonial">
                            <div class="stars">{{ str_repeat('★', max(1, min(5, (int)($testimonial['rating'] ?? 5)))) }}</div>
                            <p style="margin-bottom:10px;">"{{ $testimonial['text'] ?? '' }}"</p>
                            <div class="text-sm text-muted">— {{ $testimonial['name'] ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="lp-section">
            <h2>Commander maintenant — Paiement à la livraison</h2>
            <div class="lp-order-form">
                <form method="POST" action="{{ route('landing.order', $landingPage->slug) }}">
                    @csrf
                    <div class="form-group">
                        <label class="form-label">Nom complet</label>
                        <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ville</label>
                        <input type="text" name="city" class="form-control" value="{{ old('city') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Adresse (optionnel)</label>
                        <textarea name="address" class="form-control">{{ old('address') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Quantité</label>
                        <input type="number" name="quantity" class="form-control" value="{{ old('quantity', 1) }}" min="1" required>
                    </div>
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul style="margin:0;padding-left:18px;">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary btn-block">Confirmer ma commande</button>
                    <p class="text-sm text-muted mt-3" style="text-align:center;">Paiement en espèces à la réception de votre colis.</p>
                </form>
            </div>
        </div>
    </div>

    @if($landingPage->whatsapp_number)
        <a class="lp-whatsapp-fab" href="https://wa.me/{{ preg_replace('/\D/', '', $landingPage->whatsapp_number) }}" target="_blank" aria-label="WhatsApp">
            <x-icon name="whatsapp" style="fill:#fff;stroke:none;" />
        </a>
    @endif
</body>
</html>
