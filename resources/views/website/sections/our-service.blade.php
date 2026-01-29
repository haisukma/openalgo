<section class="about-section-3 fix section-padding">
    <div class="about-shape">
        <img src="{{ asset('assets/niotech/images/about/shape.png') }}" alt="img">
    </div>
    <div class="container">
        <div class="about-wrapper-3">
            <div class="row g-4 align-items-center">

                <div class="col-lg-6">
                    <div class="about-image">
                        <img src="{{ settings()['about_image'] ? asset('storage/' . settings()['about_image']) : asset('assets/images/dummy/our-service/image.png') }}" alt="img">
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="about-content">
                        <div class="section-title">
                            <div class="subtitle wow fadeInUp" data-wow-delay=".2s">
                                {{ settings()['about_subtitle'] ?? 'Our Service' }}
                                <img src="{{ asset('assets/niotech/images/icon/fireIcon.svg') }}" alt="icon">
                            </div>
                            <h2 class="title wow fadeInUp" data-wow-delay=".4s">
                                {{ settings()['about_title'] ?? 'We Provide the Best Quality' }}
                            </h2>
                            <p class="wow fadeInUp" data-wow-delay=".6s">
                                {{ settings()['about_description'] ?? '' }}
                            </p>
                        </div>

                        @php
                            $items = json_decode(settings()['about_items'] ?? '[]', true);
                        @endphp

                        <ul class="wow fadeInUp" data-wow-delay=".3s">
                            @foreach ($items as $item)
                                <li>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="17" height="20" fill="none">
                                        <path d="M6.47 1.19C7.72 0.46 9.27 0.46 10.52 1.19l4.5 2.65C16.25 4.56 17 5.87 17 7.28v5.43c0 1.42-.75 2.73-1.97 3.45l-4.5 2.65c-1.25.74-2.8.74-4.05 0l-4.5-2.65C.75 15.44 0 14.13 0 12.71V7.29c0-1.42.75-2.73 1.97-3.45l4.5-2.65z" fill="#7444FD" />
                                        <circle cx="8.5" cy="10.5" r="3.5" fill="white" />
                                    </svg>

                                    <b>{{ $item['item_title'] }} :</b>
                                    <span>{{ $item['item_text'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>