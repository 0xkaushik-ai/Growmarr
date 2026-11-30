<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$services = [];
$projects = [];
$testimonials = [];
$siteWarning = null;

try {
    $pdo = db();
    $services = $pdo->query('SELECT id, name, description, icon FROM services WHERE is_active = 1 ORDER BY display_order, id')->fetchAll();
    $projects = $pdo->query('SELECT id, title, category, description, image_path, is_demo FROM portfolio WHERE is_published = 1 ORDER BY created_at DESC, id DESC')->fetchAll();
    $testimonials = $pdo->query('SELECT client_name, role, company, quote FROM testimonials WHERE is_published = 1 ORDER BY created_at DESC')->fetchAll();
} catch (Throwable $exception) {
    error_log('Growmarr public content could not be loaded (' . get_class($exception) . ': ' . $exception->getMessage() . ').');
    $siteWarning = is_production() ? null : 'Website content is in preview mode. Make sure the storage/ directory is writable (see README.md) to enable portfolio and admin-managed content.';
    $services = [
        ['name' => 'Social Media Marketing', 'description' => 'Build a distinctive social presence with thoughtful strategy, consistent content and community-first management.', 'icon' => 'social'],
        ['name' => 'Performance Marketing & Paid Ads', 'description' => 'Reach the right people with carefully structured campaigns, clear reporting and ongoing creative testing.', 'icon' => 'target'],
        ['name' => 'Branding & Creative Design', 'description' => 'Create a memorable brand system and polished visual assets that make your business easier to recognize.', 'icon' => 'design'],
        ['name' => 'Content Creation & Video Editing', 'description' => 'Turn your ideas into engaging short-form video and useful content shaped around your audience and goals.', 'icon' => 'video'],
    ];
}

$baseUrl = app_url();
$categories = array_values(array_unique(array_filter(array_column($projects, 'category'))));
$iconMarkup = [
    'social' => '<svg viewBox="0 0 48 48" aria-hidden="true"><rect x="7" y="7" width="34" height="34" rx="11"/><circle cx="24" cy="24" r="8"/><circle cx="35" cy="13" r="2" class="fill-icon"/></svg>',
    'target' => '<svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="17"/><circle cx="24" cy="24" r="9"/><circle cx="24" cy="24" r="2" class="fill-icon"/><path d="m25 23 12-12"/></svg>',
    'design' => '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="m24 5 5.3 13.7L43 24l-13.7 5.3L24 43l-5.3-13.7L5 24l13.7-5.3L24 5Z"/><circle cx="35" cy="12" r="3"/></svg>',
    'video' => '<svg viewBox="0 0 48 48" aria-hidden="true"><rect x="6" y="10" width="36" height="28" rx="8"/><path d="m20 18 11 6-11 6V18Z" class="fill-icon"/></svg>',
    'spark' => '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="m24 5 4.5 14.5L43 24l-14.5 4.5L24 43l-4.5-14.5L5 24l14.5-4.5L24 5Z"/></svg>',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Growmarr Media — Grow Beyond Limits</title>
    <meta name="description" content="Growmarr Media is a 360-degree digital marketing and creative growth agency. We help ambitious brands grow with strategy, design and digital campaigns.">
    <meta name="theme-color" content="#111a17">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Growmarr Media — Grow Beyond Limits">
    <meta property="og:description" content="Creative thinking. Clear strategy. Digital growth built around your business.">
    <meta property="og:url" content="<?= h($baseUrl) ?>/">
    <meta property="og:image" content="<?= h($baseUrl) ?>/assets/images/og-image.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="<?= h($baseUrl) ?>/">
    <link rel="icon" href="/assets/images/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="icon" href="/assets/images/logo-192.png" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/styles.css">
    <script src="/assets/js/main.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<?php if ($siteWarning !== null): ?>
    <div class="setup-notice" role="status"><?= h($siteWarning) ?></div>
<?php endif; ?>
<header class="site-header" id="top">
    <div class="nav-shell">
        <a class="brand" href="#top" aria-label="Growmarr Media home">
            <img class="brand-logo" src="/assets/images/logo-128.webp" width="48" height="48" alt="" decoding="async">
            <span class="brand-type">growmarr<span>media</span></span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="primary-nav">
            <span></span><span></span>
        </button>
        <nav class="primary-nav" id="primary-nav" aria-label="Primary navigation">
            <a href="#top">Home</a>
            <a href="#about">About</a>
            <a href="#services">Services</a>
            <a href="#work">Our work</a>
            <a href="#process">Process</a>
            <a href="#contact">Contact</a>
            <a class="nav-cta" href="#contact">Let's talk <span aria-hidden="true">↗</span></a>
        </nav>
    </div>
</header>

<main id="main">
    <section class="hero section-wrap">
        <div class="hero-copy reveal">
            <p class="eyebrow"><span class="eyebrow-dot"></span> Independent creative growth agency</p>
            <h1>Grow beyond<br><span class="headline-accent">limits.</span></h1>
            <p class="hero-intro">Big ideas deserve a bigger stage. We bring strategy, creative and digital marketing together to help ambitious businesses find their next level.</p>
            <div class="hero-actions">
                <a class="button button-lime" href="#contact">Let's grow together <span aria-hidden="true">↗</span></a>
                <a class="text-link" href="#work">Explore our work <span aria-hidden="true">↓</span></a>
            </div>
            <div class="hero-note"><span class="note-line"></span><span>Curiosity first. Growth always.</span></div>
        </div>
        <div class="hero-art reveal" aria-label="Abstract creative collage in vibrant Growmarr colors" role="img">
            <div class="art-grid"></div>
            <div class="art-orbit orbit-one"></div>
            <div class="art-orbit orbit-two"></div>
            <div class="art-sun"><span>G</span></div>
            <div class="art-ribbon">IDEAS INTO IMPACT · IDEAS INTO IMPACT ·</div>
            <div class="art-sticker sticker-top">MAKE<br>ROOM <span>✳</span></div>
            <div class="art-sticker sticker-bottom"><span>✦</span> YOUR NEXT<br>CHAPTER</div>
            <div class="art-scribble" aria-hidden="true">↗</div>
            <span class="art-caption">STRATEGY / CREATIVE / GROWTH</span>
        </div>
        <div class="hero-bottom">
            <span>Scroll to discover</span>
            <span class="hero-scroll" aria-hidden="true">↓</span>
            <span class="hero-index">GROW BEYOND LIMITS</span>
        </div>
    </section>

    <section class="signal-bar" aria-label="Agency highlights">
        <div class="signal-inner">
            <span>Made for ambitious brands</span><i aria-hidden="true">✳</i>
            <span>Strategy with a point of view</span><i aria-hidden="true">✳</i>
            <span>Creative that moves people</span><i aria-hidden="true">✳</i>
            <span>Growth beyond the obvious</span><i aria-hidden="true">✳</i>
        </div>
    </section>

    <section class="about section-wrap section-pad" id="about">
        <div class="section-kicker reveal"><span>01</span> A little about us</div>
        <div class="about-layout">
            <h2 class="display-heading reveal">We make<br>good things<br><span class="text-outline">happen.</span></h2>
            <div class="about-copy reveal">
                <p class="large-copy">Growmarr Media is a 360-degree digital marketing and creative growth agency for businesses ready to move forward.</p>
                <p>We bring the right people, platforms and ideas around your goals — building a brand people remember and marketing that keeps getting smarter.</p>
                <div class="mission-grid">
                    <div><span class="mini-symbol">↗</span><h3>Our mission</h3><p>Make meaningful growth feel more possible, with ambitious creative and grounded strategy.</p></div>
                    <div><span class="mini-symbol">✳</span><h3>Our vision</h3><p>Help more good businesses become the brands their audiences choose and champion.</p></div>
                </div>
            </div>
        </div>
        <div class="about-stamp" aria-hidden="true"><span>GOOD<br>ENERGY<br>ONLY</span><i>✳</i></div>
    </section>

    <section class="services section-wrap section-pad" id="services">
        <div class="section-heading reveal">
            <div><div class="section-kicker"><span>02</span> What we do</div><h2 class="display-heading">One team.<br><span class="text-outline">Full orbit.</span></h2></div>
            <p>From the first spark to the next big move, we connect every part of your digital presence.</p>
        </div>
        <div class="service-grid">
            <?php foreach ($services as $index => $service): ?>
                <?php $icon = $iconMarkup[$service['icon'] ?? ''] ?? $iconMarkup['spark']; ?>
                <article class="service-card reveal">
                    <div class="service-card-top"><span class="service-icon"><?= $icon ?></span><span class="service-number">0<?= (int) $index + 1 ?></span></div>
                    <h3><?= h($service['name']) ?></h3>
                    <p><?= h($service['description']) ?></p>
                    <a class="arrow-link" href="#contact" aria-label="Ask us about <?= h($service['name']) ?>">Let's talk <span aria-hidden="true">↗</span></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="why section-pad">
        <div class="section-wrap why-layout">
            <div class="why-title reveal"><div class="section-kicker"><span>03</span> Why Growmarr</div><h2 class="display-heading">Built around<br><span class="text-outline">your next.</span></h2><p>No off-the-shelf playbook. Just a thoughtful partner, a clear plan and the energy to make it happen.</p></div>
            <div class="why-list">
                <article class="why-item reveal"><span class="why-icon">✳</span><div><h3>Creative with a reason</h3><p>Distinctive ideas grounded in your brand, audience and goals — never creativity for creativity's sake.</p></div><span class="why-arrow">↗</span></article>
                <article class="why-item reveal"><span class="why-icon">↗</span><div><h3>Strategy that stays curious</h3><p>Clear direction, honest learning and room to adapt as your business and customers evolve.</p></div><span class="why-arrow">↗</span></article>
                <article class="why-item reveal"><span class="why-icon">◎</span><div><h3>Communication, without the fog</h3><p>Know what we're working on, why it matters and what comes next — with no jargon wall.</p></div><span class="why-arrow">↗</span></article>
                <article class="why-item reveal"><span class="why-icon">♡</span><div><h3>In it with you</h3><p>A collaborative, client-focused approach that treats your ambitions like they matter. Because they do.</p></div><span class="why-arrow">↗</span></article>
            </div>
        </div>
    </section>

    <section class="work section-wrap section-pad" id="work">
        <div class="section-heading reveal">
            <div><div class="section-kicker"><span>04</span> Selected work</div><h2 class="display-heading">Ideas, in<br><span class="text-outline">the wild.</span></h2></div>
            <p>Every good project starts with a good question. Here's a glimpse of how we think and create.</p>
        </div>
        <?php if ($projects !== []): ?>
            <div class="portfolio-filters reveal" role="group" aria-label="Filter portfolio projects">
                <button class="filter-button is-active" type="button" data-filter="all" aria-pressed="true">All work</button>
                <?php foreach ($categories as $category): ?>
                    <button class="filter-button" type="button" data-filter="<?= h($category) ?>" aria-pressed="false"><?= h($category) ?></button>
                <?php endforeach; ?>
            </div>
            <div class="portfolio-grid">
                <?php foreach ($projects as $index => $project): ?>
                    <article class="project-card reveal" data-category="<?= h($project['category']) ?>">
                        <button class="project-open" type="button" data-project-title="<?= h($project['title']) ?>" data-project-category="<?= h($project['category']) ?>" data-project-description="<?= h($project['description']) ?>" data-project-image="<?= h($project['image_path'] ?: '') ?>" aria-label="View details for <?= h($project['title']) ?>">
                            <span class="project-art project-art-<?= ($index % 4) + 1 ?>">
                                <?php if (!empty($project['image_path'])): ?><img src="<?= h($project['image_path']) ?>" alt="<?= h($project['title']) ?> project artwork" loading="lazy"><?php else: ?><span class="project-shape" aria-hidden="true"></span><?php endif; ?>
                                <span class="project-open-icon" aria-hidden="true">↗</span>
                                <?php if ((int) $project['is_demo'] === 1): ?><span class="demo-label">Sample concept</span><?php endif; ?>
                            </span>
                            <span class="project-meta"><span><span class="project-category"><?= h($project['category']) ?></span><strong><?= h($project['title']) ?></strong></span><span class="project-arrow" aria-hidden="true">↗</span></span>
                        </button>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="demo-disclaimer">Sample concepts are clearly labelled. No client results or testimonials are implied.</p>
        <?php else: ?>
            <div class="empty-work reveal"><span class="empty-spark">✳</span><h3>Good work is on its way.</h3><p>New projects will appear here as soon as they're ready to share.</p><a class="text-link" href="#contact">Start a conversation <span aria-hidden="true">↗</span></a></div>
        <?php endif; ?>
    </section>

    <section class="process section-pad" id="process">
        <div class="section-wrap">
            <div class="section-heading reveal">
                <div><div class="section-kicker"><span>05</span> The way forward</div><h2 class="display-heading">Good growth<br>is <span class="text-outline">a process.</span></h2></div>
                <p>Clear steps keep big ambitions moving. Here's how we make progress feel purposeful.</p>
            </div>
            <div class="process-track">
                <article class="process-step reveal"><span class="step-index">01</span><span class="step-symbol">⌕</span><h3>Discover</h3><p>We listen, ask better questions and get to know your business, audience and ambitions.</p></article>
                <article class="process-step reveal"><span class="step-index">02</span><span class="step-symbol">✳</span><h3>Strategize</h3><p>We turn what we learn into clear priorities, the right channels and a plan you can believe in.</p></article>
                <article class="process-step reveal"><span class="step-index">03</span><span class="step-symbol">↗</span><h3>Create & launch</h3><p>We bring the work to life, put it in front of people and keep communication flowing.</p></article>
                <article class="process-step reveal"><span class="step-index">04</span><span class="step-symbol">◎</span><h3>Learn & grow</h3><p>We pay attention, share what we're learning and make the next move count.</p></article>
            </div>
        </div>
    </section>

    <?php if ($testimonials !== []): ?>
        <section class="testimonials section-wrap section-pad" aria-labelledby="testimonial-title">
            <div class="section-heading reveal"><div><div class="section-kicker"><span>06</span> Kind words</div><h2 id="testimonial-title" class="display-heading">From the<br><span class="text-outline">people side.</span></h2></div><p>Shared with permission by the people who make the work worth doing.</p></div>
            <div class="testimonial-grid">
                <?php foreach ($testimonials as $testimonial): ?>
                    <figure class="testimonial-card reveal"><span class="quote-mark" aria-hidden="true">“</span><blockquote><?= nl2br(h($testimonial['quote'])) ?></blockquote><figcaption><strong><?= h($testimonial['client_name']) ?></strong><span><?= h(implode(' · ', array_filter([$testimonial['role'], $testimonial['company']]))) ?></span></figcaption></figure>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="instagram section-pad">
        <div class="section-wrap instagram-layout">
            <div class="instagram-copy reveal"><div class="section-kicker"><span>✳</span> A little more Growmarr</div><h2 class="display-heading">Come say<br><span class="text-outline">hello.</span></h2><p>Follow along for creative notes, studio moments and more of what makes us tick.</p><a class="button button-dark" href="https://www.instagram.com/growmarr_media/" target="_blank" rel="noopener noreferrer">Find us on Instagram <span aria-hidden="true">↗</span></a></div>
            <div class="social-preview reveal" aria-label="Studio preview cards; this is not a live Instagram feed">
                <a class="social-tile social-tile-one" href="https://www.instagram.com/growmarr_media/" target="_blank" rel="noopener noreferrer"><span class="tile-top">STUDIO NOTE 01</span><span class="tile-big">Make it<br>mean <i>more.</i></span><span class="tile-bottom">@growmarr_media ↗</span></a>
                <a class="social-tile social-tile-two" href="https://www.instagram.com/growmarr_media/" target="_blank" rel="noopener noreferrer"><span class="tile-orbit" aria-hidden="true">✳</span><span class="tile-top">A GOOD REMINDER</span><span class="tile-big">Your next<br>idea is <i>in there.</i></span><span class="tile-bottom">@growmarr_media ↗</span></a>
                <a class="social-tile social-tile-three" href="https://www.instagram.com/growmarr_media/" target="_blank" rel="noopener noreferrer"><span class="tile-top">THE GROWMARR WAY</span><span class="tile-big">Think<br>brighter<span>↗</span></span><span class="tile-bottom">@growmarr_media ↗</span></a>
                <p class="social-disclaimer">Studio preview — not a live Instagram feed.</p>
            </div>
        </div>
    </section>

    <section class="faq section-wrap section-pad" id="faq">
        <div class="faq-layout">
            <div class="faq-heading reveal"><div class="section-kicker"><span>07</span> Good questions</div><h2 class="display-heading">A few things<br><span class="text-outline">you might ask.</span></h2><p>Still wondering about something? We're always up for a conversation.</p><a class="text-link" href="#contact">Ask us directly <span aria-hidden="true">↗</span></a></div>
            <div class="faq-list reveal">
                <details><summary>What does a 360-degree digital marketing agency do?<span aria-hidden="true">+</span></summary><p>We connect strategy, social media, paid campaigns, brand creative and content so your digital presence feels cohesive and works toward the same business goals.</p></details>
                <details><summary>Which kinds of businesses do you work with?<span aria-hidden="true">+</span></summary><p>We love working with ambitious businesses that value thoughtful creative and clear communication. Tell us where you're headed and we'll see if we're a good fit.</p></details>
                <details><summary>How do we get started?<span aria-hidden="true">+</span></summary><p>Share a little about your business and what you'd like to achieve using the contact form. We'll get back to you to learn more and talk through possible next steps.</p></details>
                <details><summary>How do you measure progress?<span aria-hidden="true">+</span></summary><p>We agree on relevant goals together, then use appropriate platform and campaign data to understand what's working and where to improve. We don't promise one-size-fits-all outcomes.</p></details>
                <details><summary>Can you work with our in-house team?<span aria-hidden="true">+</span></summary><p>Absolutely. We can collaborate with your existing team and partners, clarify responsibilities and fill the creative or marketing gaps that need attention.</p></details>
            </div>
        </div>
    </section>

    <section class="contact section-pad" id="contact">
        <div class="section-wrap contact-layout">
            <div class="contact-copy reveal"><div class="section-kicker"><span>08</span> Your move</div><h2 class="display-heading">Ready for<br><span class="text-outline">what's next?</span></h2><p>Tell us what you're working towards. Vanshaheer and the team will bring good questions and a fresh perspective.</p>
                <a class="contact-detail" href="mailto:growmarr17@gmail.com"><span class="detail-icon">✉</span><span><small>Drop us a line</small><strong>growmarr17@gmail.com</strong></span><span class="detail-arrow">↗</span></a>
                <a class="contact-detail" href="https://wa.me/919262666180" target="_blank" rel="noopener noreferrer"><span class="detail-icon">◉</span><span><small>Message us on WhatsApp</small><strong>+91 92626 66180</strong></span><span class="detail-arrow">↗</span></a>
            </div>
            <form class="contact-form reveal" id="contact-form" action="/contact.php" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <div class="hp-field" aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="form-heading"><span>LET'S START WITH A HELLO</span><span aria-hidden="true">✳</span></div>
                <div class="form-row">
                    <label>Your name <span>*</span><input name="name" autocomplete="name" maxlength="120" required></label>
                    <label>Email address <span>*</span><input type="email" name="email" autocomplete="email" maxlength="254" required></label>
                </div>
                <div class="form-row">
                    <label>Phone number<input name="phone" type="tel" autocomplete="tel" maxlength="40"></label>
                    <label>Business name<input name="business_name" autocomplete="organization" maxlength="160"></label>
                </div>
                <div class="form-row">
                    <label>What are you interested in?
                        <select name="service_interested">
                            <option value="">Choose a service</option>
                            <?php foreach ($services as $service): ?><option value="<?= h($service['name']) ?>"><?= h($service['name']) ?></option><?php endforeach; ?>
                            <option value="Something else">Something else</option>
                        </select>
                    </label>
                    <label>Monthly budget <span class="optional">(optional)</span>
                        <select name="budget">
                            <option value="">Prefer not to say</option><option>Under ₹25,000</option><option>₹25,000 – ₹50,000</option><option>₹50,000 – ₹1,00,000</option><option>₹1,00,000+</option><option>Let's discuss</option>
                        </select>
                    </label>
                </div>
                <label class="message-label">Tell us a little about your goals <span>*</span><textarea name="message" rows="4" maxlength="5000" required></textarea></label>
                <div class="form-bottom"><button class="button button-lime" type="submit"><span class="submit-label">Send your note</span><span class="button-arrow" aria-hidden="true">↗</span></button><span class="form-note">We'll be in touch as soon as we can.</span></div>
                <p class="form-feedback" id="form-feedback" role="status" aria-live="polite"></p>
            </form>
        </div>
    </section>

    <section class="final-cta section-wrap">
        <div class="final-cta-inner reveal"><span class="final-star" aria-hidden="true">✳</span><div><p class="eyebrow">Good things grow together</p><h2>Let's make<br>your next <em>happen.</em></h2></div><a class="button button-dark" href="https://wa.me/919262666180" target="_blank" rel="noopener noreferrer">Start on WhatsApp <span aria-hidden="true">↗</span></a></div>
    </section>
</main>

<footer class="site-footer">
    <div class="section-wrap footer-main">
        <div class="footer-brand"><a class="brand" href="#top"><img class="brand-logo" src="/assets/images/logo-128.webp" width="48" height="48" alt="" decoding="async"><span class="brand-type">growmarr<span>media</span></span></a><p>Grow beyond limits.<br>Growmarr Media — creative growth, with heart.</p></div>
        <div class="footer-col"><h2>Explore</h2><a href="#about">About</a><a href="#services">Services</a><a href="#work">Our work</a><a href="#process">Our process</a><a href="#faq">FAQs</a></div>
        <div class="footer-col"><h2>Say hello</h2><a href="mailto:growmarr17@gmail.com">Email us</a><a href="https://wa.me/919262666180" target="_blank" rel="noopener noreferrer">WhatsApp</a><a href="https://www.instagram.com/growmarr_media/" target="_blank" rel="noopener noreferrer">Instagram ↗</a></div>
        <div class="footer-orbit" aria-hidden="true"><span>G</span><i>✳</i></div>
    </div>
    <div class="section-wrap footer-bottom"><span>© <?= date('Y') ?> Growmarr Media. All good things reserved.</span><span>Made for the next big thing <i>✳</i></span><a href="#top">Back to top ↑</a></div>
</footer>

<button class="back-to-top" type="button" aria-label="Back to top">↑</button>
<dialog class="project-dialog" id="project-dialog" aria-labelledby="dialog-title">
    <form method="dialog"><button class="dialog-close" aria-label="Close project details">×</button></form>
    <img class="dialog-image" alt="" hidden>
    <div class="dialog-copy"><span class="dialog-category"></span><h2 id="dialog-title"></h2><p class="dialog-description"></p></div>
</dialog>
</body>
</html>
