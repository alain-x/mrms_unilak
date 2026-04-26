<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

ensure_session_started();
$user = current_user();

if ($user) {
    if ($user['role'] === 'admin') {
        redirect(base_url('/dashboards/admin.php'));
    }
    if ($user['role'] === 'staff') {
        redirect(base_url('/dashboards/staff.php'));
    }
    redirect(base_url('/dashboards/student.php'));
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UNILAK MRMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
        }

        :root {
            --hero-wave-top: 52%;
            --hero-wave-offset: -1px;
        }

        .hero {
            position: relative;
            background: linear-gradient(135deg, #8b1e1e 0%, #1a3c6e 50%, #968f07 100%);
            color: white;
            padding: 80px 0;
            overflow: hidden;
        }

        .hero-wave {
            position: absolute;
            left: 0;
            top: var(--hero-wave-top);
            bottom: var(--hero-wave-offset);
            width: 100%;
            line-height: 0;
            pointer-events: none;
            z-index: 0;
        }

        .hero-wave svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .hero .container {
            position: relative;
            z-index: 1;
        }

        .badge-top {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 50px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            font-size: 13px;
        }

        .hero h1 {
            font-weight: 700;
        }

        .highlight {
            color: #f2b705;
        }

        .hero p {
            color: rgba(255,255,255,0.85);
            max-width: 650px;
            margin: auto;
        }

        .btn-custom {
            font-weight: 600;
            padding: 10px 22px;
            border-radius: 6px;
        }

        .btn-warning {
            background-color: #f2b705;
            border: none;
        }

        .btn-warning:hover {
            background-color: #d9a304;
        }

        .btn-outline-light:hover {
            background-color: white;
            color: #0b2a56;
        }

        .hero-actions {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .hero-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 140px;
            padding: 11px 22px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.2px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.18);
            transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease, color 180ms ease, border-color 180ms ease;
        }

        .hero-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 30px rgba(0,0,0,0.22);
        }

        .hero-btn-primary {
            background: #f2b705;
            color: #12233a;
            border: 1px solid rgba(255,255,255,0.0);
        }

        .hero-btn-primary:hover {
            background: #ffc836;
            color: #0b1b30;
        }

        .hero-btn-secondary {
            background: rgba(11, 42, 86, 0.28);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.65);
        }

        .hero-btn-secondary:hover {
            background: rgba(255,255,255,0.12);
            color: #fff;
            border-color: rgba(255,255,255,0.9);
        }

        .hero-btn svg {
            width: 16px;
            height: 16px;
            display: block;
        }

        .section-dark {
            background: #163a63;
            padding: 70px 0;
            color: #fff;
        }

        .section-title {
            font-weight: 800;
            letter-spacing: -0.2px;
        }

        .section-subtitle {
            color: rgba(255,255,255,0.75);
            max-width: 720px;
            margin: 0 auto;
        }

        .feature-card {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 14px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 18px 35px rgba(0,0,0,0.18);
        }

        .feature-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: rgba(242,183,5,0.18);
            border: 1px solid rgba(242,183,5,0.35);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }

        .feature-icon svg {
            width: 20px;
            height: 20px;
            color: #f2b705;
        }

        .feature-card h5 {
            font-weight: 800;
            margin-bottom: 8px;
        }

        .feature-card p {
            color: rgba(255,255,255,0.75);
            font-size: 0.95rem;
            margin-bottom: 12px;
        }

        .learn-more {
            color: #f2b705;
            font-weight: 700;
            text-decoration: none;
        }

        .learn-more:hover {
            color: #ffd45a;
            text-decoration: underline;
        }

        .section-light {
            background: #fff;
            padding: 85px 0;
        }

        .section-light .section-title {
            color: #6b0d0d;
            text-align: center;
            font-family: Georgia, 'Times New Roman', Times, serif;
            font-weight: 800;
            font-size: clamp(2.2rem, 3.4vw, 3rem);
        }

        .section-light .section-subtitle {
            color: rgba(0,0,0,0.62);
            text-align: center;
            font-size: 0.98rem;
        }

        .title-underline {
            width: 52px;
            height: 3px;
            background: #f2b705;
            margin: 14px auto 0;
            border-radius: 4px;
        }

        .timeline {
            max-width: 820px;
            margin: 56px auto 0;
            padding: 0;
        }

        .timeline-row {
            display: grid;
            grid-template-columns: 84px 1fr;
            gap: 22px;
            align-items: flex-start;
            padding: 34px 0;
            position: relative;
        }

        .timeline-row:not(:last-child)::after {
            content: "";
            position: absolute;
            left: 41px;
            top: 88px;
            bottom: -34px;
            width: 1px;
            background: rgba(193, 111, 24, 0.55);
        }

        .step-bubble {
            width: 60px;
            height: 60px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            color: #fff;
            background: radial-gradient(circle at 30% 30%, #ffb84a 0%, #b31217 52%, #6b0d0d 100%);
            box-shadow: 0 16px 34px rgba(0,0,0,0.12);
            margin-left: 8px;
        }

        .step-title {
            color: #6b0d0d;
            font-weight: 900;
            margin-bottom: 6px;
            font-size: 1.05rem;
        }

        .step-desc {
            color: rgba(0,0,0,0.62);
            margin-bottom: 0;
            font-size: 0.95rem;
            line-height: 1.55;
        }

        @media (max-width: 576px) {
            .timeline-row {
                grid-template-columns: 92px 1fr;
            }
            .timeline-row:not(:last-child)::after {
                left: 46px;
            }
            .step-bubble {
                margin-left: 16px;
            }
        }

        .section-testimonials {
            background: #f3f6f9;
            padding: 85px 0;
        }

        .section-testimonials .section-title {
            color: #6b0d0d;
            text-align: center;
            font-family: Georgia, 'Times New Roman', Times, serif;
            font-weight: 800;
            font-size: clamp(2rem, 3.1vw, 2.8rem);
        }

        .section-testimonials .section-subtitle {
            color: rgba(0,0,0,0.60);
            text-align: center;
        }

        .testimonial-card {
            background: #fff;
            border: 1px solid rgba(0,0,0,0.08);
            border-top: 3px solid rgba(242,183,5,0.85);
            border-radius: 14px;
            padding: 22px 22px 18px;
            height: 100%;
            box-shadow: 0 18px 40px rgba(0,0,0,0.08);
        }

        .testimonial-quote {
            color: rgba(242,183,5,0.95);
            font-size: 34px;
            line-height: 1;
            font-weight: 900;
            margin-bottom: 10px;
        }

        .testimonial-text {
            color: rgba(0,0,0,0.62);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        .testimonial-footer {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: auto;
            padding-top: 10px;
        }

        .testimonial-avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 30% 30%, #ffb84a 0%, #b31217 52%, #6b0d0d 100%);
            box-shadow: 0 12px 24px rgba(0,0,0,0.12);
        }

        .testimonial-avatar svg {
            width: 16px;
            height: 16px;
            color: #fff;
        }

        .testimonial-name {
            font-weight: 800;
            color: #6b0d0d;
            margin: 0;
            font-size: 0.95rem;
        }

        .testimonial-role {
            margin: 0;
            font-size: 0.78rem;
            color: rgba(0,0,0,0.55);
        }
    </style>
</head>

<body>

<section class="hero text-center">
    <div class="hero-wave" aria-hidden="true">
        <svg viewBox="0 0 1440 260" preserveAspectRatio="none">
            <path fill="#0b2a56" d="M0,190 C150,245 320,252 460,228 C590,206 650,172 720,158 C790,144 870,146 980,162 C1110,182 1230,240 1440,206 L1440,260 L0,260 Z"></path>
        </svg>
    </div>
    <div class="container">

        <!-- Top Badge -->
        <div class="mb-4">
            <span class="badge-top">
                UNIVERSITY OF LAY ADVENTISTS OF KIGALI
            </span>
        </div>

        <!-- Title -->
        <h1 class="display-5">
            Smart Campus <br>
            <span class="highlight">Maintenance</span> System
        </h1>

        <!-- Description -->
        <p class="mt-3">
            Streamline maintenance requests, track progress in real-time, and ensure your campus facilities are
            always in top condition. Fast, efficient, and user-friendly.
        </p>

        <!-- Buttons -->
        <div class="mt-4 d-flex justify-content-center flex-wrap">
            <div class="hero-actions">
                <a href="<?= e(base_url('/auth/login.php')) ?>" class="hero-btn hero-btn-primary">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M8 5v14l11-7-11-7Z" fill="currentColor"/>
                    </svg>
                    Get Started
                </a>

                <a href="<?= e(base_url('/auth/login.php')) ?>" class="hero-btn hero-btn-secondary">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M10 17l5-5-5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M15 12H3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <path d="M21 3v18" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity="0.5"/>
                    </svg>
                    Login
                </a>
            </div>
        </div>

    </div>
</section>

<section class="section-dark">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Why Choose Our System?</h2>
            <div class="mt-2 section-subtitle">Powerful features designed to simplify campus maintenance at UNILAK</div>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7 3h10v18H7V3Z" stroke="currentColor" stroke-width="2"/>
                            <path d="M10 7h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M10 11h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h5>Easy Request Submission</h5>
                    <p>Submit maintenance requests from anywhere using any device. Add photos and descriptions for clarity.</p>
                    <a class="learn-more" href="#">Learn more →</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 19V5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M4 19H20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M7 15l3-4 3 2 4-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h5>Real-Time Tracking</h5>
                    <p>Track your request status in real-time. Know exactly where your issue is in the workflow.</p>
                    <a class="learn-more" href="#">Learn more →</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 22a3 3 0 0 0 3-3H9a3 3 0 0 0 3 3Z" fill="currentColor" opacity="0.9"/>
                            <path d="M18 16V11a6 6 0 1 0-12 0v5l-2 2h16l-2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h5>Instant Notifications</h5>
                    <p>Get instant updates via email and in-app notifications when your request status changes.</p>
                    <a class="learn-more" href="#">Learn more →</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 19h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M6 16V8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M12 16V5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M18 16v-6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h5>Analytics Dashboard</h5>
                    <p>Comprehensive analytics and reports for administrators to optimize maintenance operations.</p>
                    <a class="learn-more" href="#">Learn more →</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 3l8 4v6c0 5-3.5 8.5-8 9-4.5-.5-8-4-8-9V7l8-4Z" stroke="currentColor" stroke-width="2"/>
                            <path d="M12 7v6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M12 16h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <h5>Priority Management</h5>
                    <p>Automatic prioritization of urgent issues ensures critical problems are addressed immediately.</p>
                    <a class="learn-more" href="#">Learn more →</a>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 2l7 4v6c0 6-3.5 9.5-7 10-3.5-.5-7-4-7-10V6l7-4Z" stroke="currentColor" stroke-width="2"/>
                            <path d="M9.5 12l1.7 1.7L15 9.9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h5>Secure & Reliable</h5>
                    <p>Your data is safe with our secure system, 99.9% uptime guaranteed.</p>
                    <a class="learn-more" href="#">Learn more →</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-light">
    <div class="container">
        <h2 class="section-title">How It Works</h2>
        <div class="title-underline"></div>
        <div class="mt-3 section-subtitle">Simple 3-step process to get your maintenance issues resolved</div>

        <div class="timeline">
            <div class="timeline-row">
                <div class="step-bubble">1</div>
                <div>
                    <div class="step-title">Submit Request</div>
                    <p class="step-desc">Fill out the request form with details, location, and attach photos of the issue.</p>
                </div>
            </div>

            <div class="timeline-row">
                <div class="step-bubble">2</div>
                <div>
                    <div class="step-title">Assign &amp; Process</div>
                    <p class="step-desc">Admin assigns the request to appropriate staff member based on priority and category.</p>
                </div>
            </div>

            <div class="timeline-row">
                <div class="step-bubble">3</div>
                <div>
                    <div class="step-title">Complete &amp; Feedback</div>
                    <p class="step-desc">Staff resolves the issue, updates status, and you receive completion notification.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-testimonials">
    <div class="container">
        <h2 class="section-title">What Our Users Say</h2>
        <div class="title-underline"></div>
        <div class="mt-3 section-subtitle">Trusted by students, faculty, and staff across UNILAK campus</div>

        <div class="row g-4 mt-4">
            <div class="col-md-4">
                <div class="testimonial-card d-flex flex-column">
                    <div class="testimonial-quote">“</div>
                    <div class="testimonial-text">The maintenance system has transformed how we handle facility issues. Requests are resolved much faster now.</div>
                    <div class="testimonial-footer">
                        <div class="testimonial-avatar" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Z" fill="currentColor" opacity="0.95"/>
                                <path d="M4 20a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div>
                            <p class="testimonial-name">Dr. Sarah Johnson</p>
                            <p class="testimonial-role">Faculty Member</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="testimonial-card d-flex flex-column">
                    <div class="testimonial-quote">“</div>
                    <div class="testimonial-text">As a student, I love how easy it is to report issues. The photo upload feature is very helpful.</div>
                    <div class="testimonial-footer">
                        <div class="testimonial-avatar" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Z" fill="currentColor" opacity="0.95"/>
                                <path d="M4 20a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div>
                            <p class="testimonial-name">James Mwangi</p>
                            <p class="testimonial-role">Student</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="testimonial-card d-flex flex-column">
                    <div class="testimonial-quote">“</div>
                    <div class="testimonial-text">The analytics dashboard helps us track performance and plan preventive maintenance effectively.</div>
                    <div class="testimonial-footer">
                        <div class="testimonial-avatar" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4Z" fill="currentColor" opacity="0.95"/>
                                <path d="M4 20a8 8 0 0 1 16 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div>
                            <p class="testimonial-name">Peter Okoth</p>
                            <p class="testimonial-role">Facility Manager</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>