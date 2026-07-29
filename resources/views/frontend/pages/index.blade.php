@extends('frontend.layouts.master')

@section('title', 'ياسين جوخدار | مدرب ومطور برمجيات')

@section('content')
    <!-- ============ HERO SECTION ============ -->
    <section class="hero-section" id="hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7 order-2 order-lg-1">
                    <div class="hero-content animate-on-scroll">
                        <h1>
                            مرحباً، أنا <span id="typingText"
                                data-texts="ياسين جوخدار|مطور ويب|مدرب تقني|صانع محتوى">ياسين جوخدار</span>
                            <span class="blinking-cursor"
                                style="animation: blink 0.8s infinite; color: var(--clr-primary);">|</span>
                        </h1>
                        <p class="subtitle">
                            مدرب ومطور برمجيات متخصص في تطوير تطبيقات الويب والموبايل. أساعد المبتدئين والمحترفين على
                            تطوير مهاراتهم البرمجية من خلال دورات تدريبية عملية ومحتوى تعليمي متميز.
                        </p>
                        <div class="hero-btns">
                            <a href="{{ url('/') }}#skills" class="btn-primary-custom">
                                <i class="fas fa-code"></i> استكشف المهارات
                            </a>
                            <a href="{{ route('about') }}" class="btn-outline-custom">
                                <i class="fas fa-user"></i> حول المدرب
                            </a>
                        </div>

                        <div class="hero-stats">
                            <div class="hero-stat-item">
                                <span class="stat-num counter-num" data-count="50">0+</span>
                                <span class="stat-label">دورة تدريبية</span>
                            </div>
                            <div class="hero-stat-item">
                                <span class="stat-num counter-num" data-count="5000">0+</span>
                                <span class="stat-label">طالب</span>
                            </div>
                            <div class="hero-stat-item">
                                <span class="stat-num counter-num" data-count="10">0+</span>
                                <span class="stat-label">سنوات خبرة</span>
                            </div>
                            <div class="hero-stat-item">
                                <span class="stat-num counter-num" data-count="200">0+</span>
                                <span class="stat-label">مشروع منجز</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 order-1 order-lg-2">
                    <div class="hero-image-wrapper animate-on-scroll">
                        <div class="hero-ring"></div>
                        <img src="{{ $fa }}/images/hero.png" alt="ياسين جوخدار" class="hero-img" width="350" height="350" loading="eager">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ SKILLS SECTION ============ -->
    <section class="section-padding" id="skills">
        <div class="container">
            <div class="section-header animate-on-scroll">
                <span class="section-badge">مهاراتي</span>
                <h2>المهارات والاختصاصات</h2>
                <p>خبرة في مجالات تقنية متعددة من التطوير والإدارة إلى الأمن والاستشارات</p>
            </div>
            <div class="row g-4">
                <!-- Skill 1 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'web') }}" class="glass-panel skill-card animate-on-scroll animate-delay-1" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-globe"></i></div>
                        <h5>تطوير تطبيقات الويب</h5>
                        <p>تصميم وتطوير مواقع وتطبيقات ويب حديثة ومتجاوبة واحترافية</p>
                    </a>
                </div>
                <!-- Skill 2 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'mobile') }}" class="glass-panel skill-card animate-on-scroll animate-delay-2" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-mobile-alt"></i></div>
                        <h5>تطبيقات الجوال</h5>
                        <p>تطوير تطبيقات الهواتف الذكية متعددة المنصات للأندرويد والـ iOS</p>
                    </a>
                </div>
                <!-- Skill 3 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'security') }}" class="glass-panel skill-card animate-on-scroll animate-delay-3" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-shield-alt"></i></div>
                        <h5>أمن المعلومات</h5>
                        <p>حماية الأنظمة والبيانات وتقييم الثغرات وتطبيق أفضل الممارسات الأمنية</p>
                    </a>
                </div>
                <!-- Skill 4 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'servers') }}" class="glass-panel skill-card animate-on-scroll animate-delay-4" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-server"></i></div>
                        <h5>إدارة السيرفرات</h5>
                        <p>إعداد وإدارة الخوادم، الاستضافة، والنشر مع Linux والخدمات السحابية</p>
                    </a>
                </div>
                <!-- Skill 5 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'web') }}" class="glass-panel skill-card animate-on-scroll animate-delay-1" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-database"></i></div>
                        <h5>قواعد البيانات</h5>
                        <p>تصميم وإدارة قواعد البيانات SQL و NoSQL وتحسين الأداء</p>
                    </a>
                </div>
                <!-- Skill 6 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'devops') }}" class="glass-panel skill-card animate-on-scroll animate-delay-2" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-cloud"></i></div>
                        <h5>DevOps والسحابة</h5>
                        <p>أتمتة النشر، الحاويات، CI/CD والعمل على منصات سحابية</p>
                    </a>
                </div>
                <!-- Skill 7 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'web') }}" class="glass-panel skill-card animate-on-scroll animate-delay-3" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-project-diagram"></i></div>
                        <h5>إدارة المشاريع التقنية</h5>
                        <p>تخطيط ومتابعة المشاريع البرمجية وتنسيق الفرق التقنية</p>
                    </a>
                </div>
                <!-- Skill 8 -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="{{ route('service.show', 'web') }}" class="glass-panel skill-card animate-on-scroll animate-delay-4" style="text-decoration:none;color:inherit;display:block;height:100%;">
                        <div class="skill-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                        <h5>استشارات وتدريب تقني</h5>
                        <p>تقديم الاستشارات التقنية ودورات تدريبية في البرمجة والتكنولوجيا</p>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ CTA SECTION ============ -->
    <section class="cta-section">
        <div class="container animate-on-scroll">
            <h2>هل لديك مشروع أو استشارة تقنية؟</h2>
            <p>تصفّح المهارات أو تعرّف أكثر على خبرتي</p>
            <a href="{{ route('home') }}#skills" class="btn-light-custom">
                <i class="fas fa-rocket"></i> استكشف المهارات
            </a>
        </div>
    </section>
@endsection
