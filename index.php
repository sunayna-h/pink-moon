<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Period Tracker & Mental Health Support Portal</title>
  <link rel="stylesheet" href="assets/style.css">
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#d55c86">
  <link rel="apple-touch-icon" href="assets/icon-192.png">
</head>
<body>
  <?php include 'partials/loader.php'; ?>

  <div class="landing-header">
    <header>
      <a class="brand" href="index.php" aria-label="PeriodTracker home">
        <span class="brand-mark">
          <svg viewBox="0 0 40 40" width="30" height="30" aria-hidden="true">
            <defs>
              <linearGradient id="brandGrad" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" style="stop-color:var(--rose)"/>
                <stop offset="1" style="stop-color:var(--lilac)"/>
              </linearGradient>
            </defs>
            <rect x="2" y="2" width="36" height="36" rx="12" fill="url(#brandGrad)"/>
            <g fill="#fff" opacity="0.96">
              <circle cx="20" cy="12" r="4.1"/><circle cx="27.6" cy="17.5" r="4.1"/>
              <circle cx="24.7" cy="26.5" r="4.1"/><circle cx="15.3" cy="26.5" r="4.1"/>
              <circle cx="12.4" cy="17.5" r="4.1"/>
            </g>
            <circle cx="20" cy="20" r="3.6" fill="#fff"/>
            <circle cx="20" cy="20" r="1.9" fill="url(#brandGrad)"/>
          </svg>
        </span>
        <span class="brand-word"><span class="bw-main">Period<span class="grad">Tracker</span></span><span class="brand-tag">cycle &amp; wellbeing</span></span>
      </a>
      <nav>
        <a href="#features" data-i18n="Features">Features</a>
        <a href="login.php" data-i18n="Login">Login</a>
        <a href="register.php" data-i18n="Register">Register</a>
      </nav>
    </header>
  </div>

  <section class="hero">
    <div class="hero-copy">
      <span class="eyebrow">🌸 One calm home for your whole wellbeing</span>
      <h1>Care for your body,<br><span class="accent">nurture</span> your mind.</h1>
      <p class="hero-sub">
        Everything in one private space — mind <em>and</em> body. Personalised symptom &amp; mood
        support with food and home-remedy tips, mood rooms plus music, movie &amp; book picks to
        unwind, a warm anonymous community, real specialist support, doctor-ready reports, and
        calendar-sharing you fully control. Private by design, kind by nature.
      </p>
      <div class="cta-row">
        <a href="register.php" class="btn" data-i18n="Get Started →">Get Started →</a>
        <button type="button" class="btn js-install" data-i18n="📲 Download the app">📲 Download the app</button>
        <a href="login.php" class="btn btn-ghost" data-i18n="I already have an account">I already have an account</a>
      </div>

      <div class="stats">
        <div class="stat"><b><span data-count="28" data-suffix="-day">0</span></b><span>Cycle predictions</span></div>
        <div class="stat"><b><span data-count="20" data-suffix="+">0</span></b><span>Support specialists</span></div>
        <div class="stat"><b><span data-count="100" data-suffix="%">0</span></b><span>Private &amp; anonymous</span></div>
      </div>
    </div>

    <div class="hero-art">
      <div class="ring-card">
        <svg viewBox="0 0 200 200" role="img" aria-label="Cycle progress ring">
          <defs>
            <linearGradient id="ringGrad" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stop-color="#e14d82"/>
              <stop offset="55%" stop-color="#ff8a5b"/>
              <stop offset="100%" stop-color="#8e7bf5"/>
            </linearGradient>
          </defs>
          <circle class="ring-track" cx="100" cy="100" r="85"/>
          <circle class="ring-progress" cx="100" cy="100" r="85"/>
          <g class="ring-dot">
            <circle cx="100" cy="15" r="8" fill="#fff" stroke="#e14d82" stroke-width="3"/>
          </g>
        </svg>
        <div class="ring-label">
          <span class="day">14</span>
          <span class="phase">Ovulation window</span>
          <small>Next period in 14 days</small>
        </div>
      </div>
    </div>
  </section>

  <section class="features" id="features">
    <div class="feature-card reveal" data-tilt>
      <div class="icon">📅</div>
      <h3>Smart cycle prediction</h3>
      <p>A calendar that learns your rhythm and forecasts periods, fertile days and ovulation — clearly and beautifully.</p>
    </div>
    <div class="feature-card reveal" data-tilt>
      <div class="icon">🌿</div>
      <h3>Care that fits your phase</h3>
      <p>Every symptom you log turns into tailored food, home remedies and safe over-the-counter options — for your region.</p>
    </div>
    <div class="feature-card reveal" data-tilt>
      <div class="icon">✨</div>
      <h3>A gentle productivity coach</h3>
      <p>Discover the phase you focus best in, with a fresh daily checklist that works <em>with</em> your energy, not against it.</p>
    </div>
    <div class="feature-card reveal" data-tilt>
      <div class="icon">🫂</div>
      <h3>Community &amp; mood rooms</h3>
      <p>Share or vent anonymously with Cycle Buddies, unwind in mood rooms, and enjoy music, movie &amp; book picks for exactly how you feel.</p>
    </div>
    <div class="feature-card reveal" data-tilt>
      <div class="icon">🤝</div>
      <h3>Share only what you choose</h3>
      <p>Let a partner follow just your period calendar — and only after you approve. Nothing else is ever shared.</p>
    </div>
    <div class="feature-card reveal" data-tilt>
      <div class="icon">🧠</div>
      <h3>Support &amp; doctor-ready reports</h3>
      <p>Mood tracking, wellness resources, real specialists, and a clean PDF to bring to your next appointment.</p>
    </div>
  </section>

  <section class="why-band reveal">
    <h2>Why it feels different</h2>
    <div class="why-grid">
      <div class="why-item"><span>💡</span><p><strong>Guidance, not just tracking.</strong> Every log becomes something genuinely useful for your day.</p></div>
      <div class="why-item"><span>🔒</span><p><strong>Private by design.</strong> Post anonymously, and share your calendar only with people you approve.</p></div>
      <div class="why-item"><span>💗</span><p><strong>Built around how you feel.</strong> Body, mood and energy — supported all month, not just on period days.</p></div>
    </div>
    <a href="register.php" class="btn" style="margin-top:1.4rem;">Start your free space →</a>
  </section>

  <footer>
    &copy; <?php echo date("Y"); ?> PeriodTracker — Period Tracker &amp; Mental Health Support Portal.
  </footer>

  <script src="assets/app.js"></script>
</body>
</html>
