@php
    $contactSite=app(\App\Services\PublicSiteSettings::class)->publicChannelValues();
    $contactWa=$contactSite['official_whatsapp_number']?app(\App\Services\WhatsAppLinkService::class)->supportUrl():null;
    $contactSocial=array_filter(['Instagram'=>$contactSite['social_instagram'],'YouTube'=>$contactSite['social_youtube'],'TikTok'=>$contactSite['social_tiktok']]);
@endphp
@if($contactWa || $contactSite['support_email'] || $contactSite['support_url'] || $contactSocial)
<div class="public-channel-list">
@if($contactWa)<p><a class="button button-outline public-contact-wa" href="{{ $contactWa }}" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">Buka WhatsApp resmi <svg class="icon" aria-hidden="true"><use href="#ic-arrow-up-right"></use></svg></a></p>@unless($contactCompact)<p class="small muted">Membuka WhatsApp tidak mengirim pesan secara otomatis.</p>@endunless @endif
@if($contactSite['support_email'])<p>Email bantuan resmi: <a href="mailto:{{ $contactSite['support_email'] }}">{{ $contactSite['support_email'] }}</a></p>@endif
@if($contactSite['support_url'])<p><a class="text-link" href="{{ $contactSite['support_url'] }}" target="_blank" rel="noopener noreferrer">Buka kanal bantuan resmi <svg class="icon icon-small" aria-hidden="true"><use href="#ic-arrow-up-right"></use></svg></a></p>@endif
@if($contactSocial)<p class="public-editorial-actions">@foreach($contactSocial as $name=>$url)<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $name }} resmi</a>@endforeach</p>@endif
</div>
@elseif(!$contactCompact)<p>Kanal bantuan eksternal belum tersedia.</p>@endif
