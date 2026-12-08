<?php
include 'DBconnect.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$uid = (int) $_SESSION['user_id'];

/* ---------------- Fetch cycles ---------------- */
$cycles = [];
$res = $conn->query("SELECT start_date, end_date FROM cycles WHERE patient_id=$uid ORDER BY start_date ASC");
while ($row = $res->fetch_assoc()) $cycles[] = $row;

/* Average cycle length */
$lengths = [];
for ($i = 1; $i < count($cycles); $i++) {
    $lengths[] = (strtotime($cycles[$i]['start_date']) - strtotime($cycles[$i - 1]['start_date'])) / 86400;
}
$avgCycle = count($lengths) ? (int) round(array_sum($lengths) / count($lengths)) : 28;

/* Average period length */
$plens = [];
foreach ($cycles as $c) {
    if (!empty($c['end_date'])) $plens[] = (strtotime($c['end_date']) - strtotime($c['start_date'])) / 86400 + 1;
}
$periodLen = count($plens) ? (int) round(array_sum($plens) / count($plens)) : 5;

/* Sorted cycle-start timestamps for phase lookup */
$startTs = array_map(function ($c) { return strtotime($c['start_date']); }, $cycles);

/* Phase from a 1-based day in the cycle */
function phase_for_day($day, $avgCycle, $periodLen) {
    $ov = max($periodLen + 2, $avgCycle - 14);
    if ($day < 1) return 'Upcoming';
    if ($day <= $periodLen) return 'Menstrual';
    if ($day >= $ov - 1 && $day <= $ov + 1) return 'Ovulation';
    if ($day < $ov - 1) return 'Follicular';
    return 'Luteal';
}

/* Phase for an arbitrary date (uses most recent cycle start on/before it) */
function phase_for_date($ts, $startTs, $avgCycle, $periodLen) {
    $best = null;
    foreach ($startTs as $s) { if ($s <= $ts) $best = $s; }
    if ($best === null) return null;
    $days = (int) floor(($ts - $best) / 86400);
    if ($days < 0 || $days > $avgCycle + 10) return null;
    return phase_for_day($days + 1, $avgCycle, $periodLen);
}

/* Current phase + day */
$today = strtotime(date('Y-m-d'));
$cycleDay = null; $phase = 'Upcoming';
if (count($cycles)) {
    $lastStart = strtotime(end($cycles)['start_date']);
    $daysSince = (int) floor(($today - $lastStart) / 86400);
    if ($daysSince >= 0) {
        $cycleDay = $daysSince + 1;
        $phase = phase_for_day($cycleDay, $avgCycle, $periodLen);
    }
}

/* ---------------- Phase coaching content ---------------- */
$phaseInfo = [
    'Menstrual'  => ['emoji' => '🌙', 'color' => '#f43f5e', 'desc' => 'Your period is here. Energy dips naturally — rest counts as progress.',
        'Nourish' => 'Iron-rich foods: spinach, lentils, beetroot. Warm drinks over caffeine.',
        'Move'    => 'Gentle yoga, stretching, or a slow walk.',
        'Mind'    => 'Journal, rest, and be kind to yourself.'],
    'Follicular' => ['emoji' => '🌱', 'color' => '#22c55e', 'desc' => 'Estrogen and energy are rising — a great window to begin things.',
        'Nourish' => 'Fresh vegetables, fermented foods, lean protein.',
        'Move'    => 'Try a new or higher-energy workout.',
        'Mind'    => 'Plan, brainstorm, and start new projects.'],
    'Ovulation'  => ['emoji' => '☀️', 'color' => '#f59e0b', 'desc' => 'Peak energy and confidence around ovulation.',
        'Nourish' => 'Fiber and antioxidants; plenty of water.',
        'Move'    => 'High-intensity training feels good now.',
        'Mind'    => 'Socialise and have important conversations.'],
    'Luteal'     => ['emoji' => '🍂', 'color' => '#8b5cf6', 'desc' => 'Winding down. PMS may show up late in this phase.',
        'Nourish' => 'Magnesium (nuts, dark chocolate), complex carbs; ease off sugar & caffeine.',
        'Move'    => 'Pilates, strength, and gentle wind-down.',
        'Mind'    => 'Mindfulness and extra rest; prepare to slow down.'],
    'Upcoming'   => ['emoji' => '🔮', 'color' => '#6d5dd3', 'desc' => 'Log a couple of cycles to unlock your personalised phase guidance.',
        'Nourish' => 'Eat balanced, colourful meals and stay hydrated.',
        'Move'    => 'Move in a way that feels good today.',
        'Mind'    => 'Check in with how you feel and rest when needed.'],
];
$pi = $phaseInfo[$phase];

/* ---------------- Wellness score (last 14 days) ---------------- */
$since = date('Y-m-d', strtotime('-14 days'));
$loggedDays = [];
if ($q = $conn->query("SELECT DISTINCT date FROM activity_log WHERE patient_id=$uid AND date>='$since'"))
    while ($r = $q->fetch_assoc()) $loggedDays[$r['date']] = 1;
if ($q = $conn->query("SELECT DISTINCT date FROM symptom_log WHERE patient_id=$uid AND date>='$since'"))
    while ($r = $q->fetch_assoc()) $loggedDays[$r['date']] = 1;

$avgProd = null;
if ($q = $conn->query("SELECT AVG(productivity_score) a FROM activity_log WHERE patient_id=$uid AND date>='$since'"))
    $avgProd = $q->fetch_assoc()['a'];
$avgSev = null;
if ($q = $conn->query("SELECT AVG(severity_level) a FROM symptom_log WHERE patient_id=$uid AND date>='$since'"))
    $avgSev = $q->fetch_assoc()['a'];

$consistency = min(1, count($loggedDays) / 14);
$prodNorm    = $avgProd !== null ? ((float)$avgProd) / 10 : 0.5;
$symWell     = $avgSev  !== null ? (5 - (float)$avgSev) / 4 : 0.7;

// A brand-new account with nothing logged has no score yet — show 0, not a
// misleading number from the neutral defaults above.
$hasData = (count($loggedDays) > 0) || ($avgProd !== null) || ($avgSev !== null);
if (!$hasData) {
    $score = 0;
    $scoreLabel = 'No data yet';
} else {
    $score = (int) round(100 * (0.40 * $consistency + 0.35 * $prodNorm + 0.25 * $symWell));
    $score = max(0, min(100, $score));
    $scoreLabel = $score >= 80 ? 'Thriving' : ($score >= 60 ? 'Balanced' : ($score >= 40 ? 'Take it easy' : 'Needs care'));
}

/* ---------------- Productivity trend (last 10 entries) ---------------- */
$trend = [];
if ($q = $conn->query("SELECT date, productivity_score FROM activity_log WHERE patient_id=$uid ORDER BY date DESC LIMIT 10"))
    while ($r = $q->fetch_assoc()) $trend[] = $r;
$trend = array_reverse($trend);

/* ---------------- Phase ↔ productivity correlation ---------------- */
$phaseProd = ['Menstrual' => [], 'Follicular' => [], 'Ovulation' => [], 'Luteal' => []];
if ($q = $conn->query("SELECT date, productivity_score FROM activity_log WHERE patient_id=$uid AND productivity_score IS NOT NULL")) {
    while ($r = $q->fetch_assoc()) {
        $ph = phase_for_date(strtotime($r['date']), $startTs, $avgCycle, $periodLen);
        if ($ph && isset($phaseProd[$ph])) $phaseProd[$ph][] = (float) $r['productivity_score'];
    }
}
$phaseAvg = [];
foreach ($phaseProd as $ph => $vals) if (count($vals)) $phaseAvg[$ph] = array_sum($vals) / count($vals);
$insightText = null;
if (count($phaseAvg) >= 2) {
    arsort($phaseAvg);
    $best = array_key_first($phaseAvg);
    $worst = array_key_last($phaseAvg);
    $insightText = "You tend to be <strong>most productive</strong> during your <strong>$best</strong> phase"
                 . " and take it easier during your <strong>$worst</strong> phase.";
}

/* ---------------- Journey / progress ---------------- */
$symCount = 0;
if ($q = $conn->query("SELECT COUNT(*) c FROM symptom_log WHERE patient_id=$uid")) $symCount = (int) $q->fetch_assoc()['c'];
$journeyDays = 0;
if ($q = $conn->query("SELECT COUNT(*) c FROM (SELECT date FROM activity_log WHERE patient_id=$uid UNION SELECT date FROM symptom_log WHERE patient_id=$uid) t"))
    $journeyDays = (int) $q->fetch_assoc()['c'];
$psyCount = 0;
if ($q = $conn->query("SELECT COUNT(*) c FROM patient_support_contacts WHERE patient_id=$uid")) $psyCount = (int) $q->fetch_assoc()['c'];
$postCount = 0;
if ($q = $conn->query("SELECT COUNT(*) c FROM community_posts WHERE user_id=$uid")) $postCount = (int) $q->fetch_assoc()['c'];

$sevTrend = [];
if ($q = $conn->query("SELECT date, AVG(severity_level) a FROM symptom_log WHERE patient_id=$uid GROUP BY date ORDER BY date ASC"))
    while ($r = $q->fetch_assoc()) $sevTrend[] = $r;
$sevTrend = array_slice($sevTrend, -8);

$prodSeries = [];
if ($q = $conn->query("SELECT productivity_score p FROM activity_log WHERE patient_id=$uid AND productivity_score IS NOT NULL ORDER BY date ASC"))
    while ($r = $q->fetch_assoc()) $prodSeries[] = (float) $r['p'];
$benefit = null;
if (count($prodSeries) >= 4) {
    $h = intdiv(count($prodSeries), 2);
    $early = array_sum(array_slice($prodSeries, 0, $h)) / $h;
    $recent = array_sum(array_slice($prodSeries, $h)) / (count($prodSeries) - $h);
    if ($recent > $early + 0.3) $benefit = "Your productivity is trending <strong>up</strong> since you started — keep going! 🎉";
    elseif ($recent < $early - 0.3) $benefit = "Productivity dipped a little recently — be gentle with yourself. 💜";
    else $benefit = "You're holding steady — consistency is its own win. 🌿";
}

/* ---------------- Feel-better suggestions (food / medicine / remedies) ---------------- */
require_once 'partials/advice.php';
$countries = pt_countries();
$country   = pt_country();

/* Most recent symptoms (last 45 days) with their latest severity */
$recentSymptoms = [];
if ($q = $conn->query("SELECT s.symptom_name, sl.severity_level
        FROM symptom_log sl JOIN symptoms s ON sl.symptom_id = s.symptom_id
        WHERE sl.patient_id=$uid AND sl.date >= '" . date('Y-m-d', strtotime('-45 days')) . "'
        ORDER BY sl.date DESC")) {
    while ($r = $q->fetch_assoc()) {
        $nm = $r['symptom_name'];
        if (!isset($recentSymptoms[$nm])) $recentSymptoms[$nm] = (int) $r['severity_level']; // first = most recent
    }
}
/* Latest logged mood */
$latestMood = null;
if ($q = $conn->query("SELECT mood_description FROM activity_log WHERE patient_id=$uid AND mood_description IS NOT NULL AND mood_description<>'' ORDER BY date DESC LIMIT 1"))
    if ($row = $q->fetch_assoc()) $latestMood = $row['mood_description'];


/* SVG ring geometry */
$circ = 2 * M_PI * 52;
$dash = $circ * ($score / 100);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Insights</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <h2>Your Insights</h2>
  <p class="muted">Personalised guidance and patterns from your own cycle, symptoms and mood.</p>

  <!-- Phase companion -->
  <div class="phase-hero" style="--phase:<?php echo $pi['color']; ?>">
    <div class="phase-emoji"><?php echo $pi['emoji']; ?></div>
    <div class="phase-copy">
      <div class="phase-name"><?php echo $phase; ?> phase<?php echo $cycleDay ? " · Day $cycleDay" : ''; ?></div>
      <p><?php echo $pi['desc']; ?></p>
    </div>
  </div>

  <div class="tips-grid">
    <div class="tip"><span class="tip-ic">🥗</span><h4>Nourish</h4><p><?php echo $pi['Nourish']; ?></p></div>
    <div class="tip"><span class="tip-ic">🧘</span><h4>Move</h4><p><?php echo $pi['Move']; ?></p></div>
    <div class="tip"><span class="tip-ic">💭</span><h4>Mind</h4><p><?php echo $pi['Mind']; ?></p></div>
  </div>

  <!-- ===== Feel-better suggestions (food / remedies / medicine) ===== -->
  <div class="feelbetter-head">
    <div>
      <h3 style="margin:0;">Feel-better suggestions 🌿</h3>
      <p class="muted" style="margin:0.2rem 0 0;">Food, home remedies and common over-the-counter options based on what you've logged.</p>
    </div>
    <form method="get" class="country-pick">
      <label for="country">Medicine for</label>
      <select id="country" name="country" onchange="this.form.submit()">
        <?php foreach ($countries as $cc): ?><option<?php echo $cc === $country ? ' selected' : ''; ?>><?php echo $cc; ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if ($latestMood): ?>
    <div class="insight-card mood-food">
      <span class="mf-emoji">🍓</span>
      <div><strong>Mood boost</strong> — your recent mood was &ldquo;<?php echo htmlspecialchars($latestMood); ?>&rdquo;. <?php echo pt_mood_food($latestMood); ?></div>
    </div>
  <?php endif; ?>

  <?php if (count($recentSymptoms)): ?>
    <div class="relief-grid">
      <?php foreach (array_slice($recentSymptoms, 0, 4, true) as $sname => $sev): ?>
        <div class="relief-card">
          <div class="relief-head">
            <span class="relief-name"><?php echo htmlspecialchars($sname); ?></span>
            <span class="sev-badge sev-<?php echo (int)$sev; ?>"><?php echo sev_label($sev) . ' · ' . (int)$sev . '/5'; ?></span>
          </div>
          <?php echo pt_relief_html($sname, $sev, $country); ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="insight-card"><p class="muted" style="margin:0;">Log your symptoms with a severity level on the <a href="symptoms.php">Symptoms</a> page, and tailored foods, home remedies and safe over-the-counter options will appear here.</p></div>
  <?php endif; ?>

  <div class="insights-two">
    <!-- Wellness score -->
    <div class="insight-card score-card">
      <h3>Wellness score</h3>
      <div class="score-ring">
        <svg viewBox="0 0 120 120">
          <circle cx="60" cy="60" r="52" class="sr-track"/>
          <circle cx="60" cy="60" r="52" class="sr-fill"
                  stroke-dasharray="<?php echo round($dash, 1) . ' ' . round($circ, 1); ?>"
                  transform="rotate(-90 60 60)"/>
        </svg>
        <div class="score-num"><?php echo $score; ?><small><?php echo $scoreLabel; ?></small></div>
      </div>
      <ul class="score-breakdown">
        <li><span>Logging consistency</span><b><?php echo round($consistency * 100); ?>%</b></li>
        <li><span>Avg productivity</span><b><?php echo $avgProd !== null ? round($avgProd, 1) . '/10' : '—'; ?></b></li>
        <li><span>Symptom comfort</span><b><?php echo $avgSev !== null ? round((5 - $avgSev) / 4 * 100) . '%' : '—'; ?></b></li>
      </ul>
      <?php if (!$hasData): ?><p class="muted score-hint">🌱 Start logging to build your score.</p><?php endif; ?>
    </div>

    <!-- Productivity trend -->
    <div class="insight-card">
      <h3>Productivity trend</h3>
      <?php if (count($trend)): ?>
        <div class="mini-chart">
          <?php foreach ($trend as $t): $p = (int)$t['productivity_score']; $h = max(8, round($p / 10 * 90)); ?>
            <div class="bar-wrap">
              <div class="bar" style="height:<?php echo $h; ?>px;" title="<?php echo htmlspecialchars($t['date']) . ': ' . $p . '/10'; ?>"></div>
              <div class="bar-label"><?php echo date('j/n', strtotime($t['date'])); ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted">Log activities to see your productivity trend.</p>
      <?php endif; ?>

      <?php if ($insightText): ?>
        <div class="smart-insight">💡 <?php echo $insightText; ?></div>
      <?php else: ?>
        <div class="smart-insight muted">💡 Keep logging your activities and cycles to unlock personalised patterns.</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ===== Your journey / progress ===== -->
  <h3 style="margin-top:1.6rem;">Your journey so far 🌱</h3>
  <p class="muted" style="margin-top:0;">Small steps add up. Here's how PeriodTracker has supported you.</p>
  <div class="insights">
    <div class="insight-card"><div class="ic-label">Days logged</div><div class="ic-value grad"><?php echo $journeyDays; ?></div><div class="ic-sub">of self-care</div></div>
    <div class="insight-card"><div class="ic-label">Symptoms tracked</div><div class="ic-value"><?php echo $symCount; ?></div><div class="ic-sub">entries</div></div>
    <div class="insight-card"><div class="ic-label">Support links</div><div class="ic-value"><?php echo $psyCount; ?></div><div class="ic-sub">specialists</div></div>
    <div class="insight-card"><div class="ic-label">Community posts</div><div class="ic-value"><?php echo $postCount; ?></div><div class="ic-sub">shared</div></div>
  </div>

  <?php if (count($sevTrend)): $maxSev = 1; foreach ($sevTrend as $s) $maxSev = max($maxSev, (float)$s['a']); ?>
  <div class="insight-card">
    <h3>Symptom intensity over time</h3>
    <p class="muted" style="font-size:.85rem;margin-top:0;">Lower, gentler bars mean easier days.</p>
    <div class="mini-chart">
      <?php foreach ($sevTrend as $s): $hh = max(8, round((float)$s['a'] / $maxSev * 80)); ?>
        <div class="bar-wrap"><div class="bar sev" style="height:<?php echo $hh; ?>px;" title="<?php echo htmlspecialchars($s['date']) . ': avg ' . round((float)$s['a'],1) . '/5'; ?>"></div><div class="bar-label"><?php echo date('j/n', strtotime($s['date'])); ?></div></div>
      <?php endforeach; ?>
    </div>
    <?php if ($benefit): ?><div class="smart-insight">📈 <?php echo $benefit; ?></div><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<script src="assets/app.js"></script>
</body>
</html>
