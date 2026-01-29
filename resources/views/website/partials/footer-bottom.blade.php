<div class="footer-bottom style1">
    <div class="container">
        <div class="footer-wrapper d-flex align-items-center justify-content-between">
            <p class="wow fadeInLeft" data-wow-delay=".3s">{{ __('Copyright ©') }} {{ settings()['company_name'] }} {{ __('2025') }}</p>
            @php
                $socialLinks = [
                    settings()['footer_facebook'] ?? null => 'fa-facebook-f',
                    settings()['footer_instagram'] ?? null => 'fa-instagram',
                    settings()['footer_linkedin'] ?? null => 'fa-linkedin-in',
                ];
            @endphp

            <ul class="social-links" data-wow-delay=".5s">
                @foreach($socialLinks as $url => $icon)
                    @if(!empty($url))
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">
                                <i class="fab {{ $icon }}"></i>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </div>
    </div>
</div>