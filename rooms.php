<?php
include 'DBconnect.php';
require_once 'partials/helpers.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = (int) $_SESSION['user_id'];

$moods = ['Happy' => '😊', 'Calm' => '😌', 'Sad' => '😢', 'Anxious' => '😰', 'Energetic' => '⚡', 'Romantic' => '💕', 'Focused' => '🎯'];
$mood = isset($_GET['mood']) && isset($moods[$_GET['mood']]) ? $_GET['mood'] : 'Happy';
$moodEsc = $conn->real_escape_string($mood);

/* ------------------- JSON API (polling) ------------------- */
if (isset($_GET['api'])) {
    header('Content-Type: application/json');
    // heartbeat: mark me present in this room
    $conn->query("INSERT INTO room_presence (mood,user_id,last_seen) VALUES ('$moodEsc',$uid,NOW()) ON DUPLICATE KEY UPDATE last_seen=NOW()");

    if ($_GET['api'] === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $m = trim($_POST['message'] ?? '');
        if ($m !== '') {
            $stmt = $conn->prepare("INSERT INTO room_messages (mood,user_id,message) VALUES (?,?,?)");
            $stmt->bind_param("sis", $mood, $uid, $m); $stmt->execute(); $stmt->close();
        }
        echo json_encode(['ok' => true]); exit;
    }
    if ($_GET['api'] === 'media' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $type = in_array($_POST['type'] ?? '', ['song','movie','book']) ? $_POST['type'] : 'song';
        if ($title !== '' && preg_match('~^https?://~i', $url)) {
            $stmt = $conn->prepare("INSERT INTO room_media (mood,user_id,media_type,title,url) VALUES (?,?,?,?,?)");
            $stmt->bind_param("sisss", $mood, $uid, $type, $title, $url); $stmt->execute(); $stmt->close();
        }
        echo json_encode(['ok' => true]); exit;
    }

    // poll: latest messages, media, and who's here now
    $out = ['messages' => [], 'media' => [], 'here' => []];
    $res = $conn->query("SELECT rm.id, rm.message, rm.created_at, u.user_name, u.avatar, rm.user_id
                         FROM room_messages rm LEFT JOIN users u ON rm.user_id=u.user_id
                         WHERE rm.mood='$moodEsc' ORDER BY rm.id DESC LIMIT 40");
    while ($r = $res->fetch_assoc()) $out['messages'][] = $r;
    $out['messages'] = array_reverse($out['messages']);

    $res = $conn->query("SELECT rmd.id, rmd.media_type, rmd.title, rmd.url, u.user_name
                         FROM room_media rmd LEFT JOIN users u ON rmd.user_id=u.user_id
                         WHERE rmd.mood='$moodEsc' ORDER BY rmd.id DESC LIMIT 24");
    while ($r = $res->fetch_assoc()) $out['media'][] = $r;

    $res = $conn->query("SELECT u.user_name, u.avatar FROM room_presence p JOIN users u ON p.user_id=u.user_id
                         WHERE p.mood='$moodEsc' AND p.last_seen >= (NOW() - INTERVAL 45 SECOND)");
    while ($r = $res->fetch_assoc()) $out['here'][] = $r;

    echo json_encode($out); exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mood Rooms</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php include 'partials/nav.php'; ?>

<div class="container">
  <h2>Mood Rooms 🎉 <span class="muted" style="font-size:1rem;font-weight:400;">— feel it together</span></h2>
  <p class="muted">Join the room that matches your mood. Share songs &amp; movies that play right here, and chat with people feeling the same way.</p>

  <div class="mood-chips">
    <?php foreach ($moods as $m => $e): ?>
      <a href="?mood=<?php echo urlencode($m); ?>" class="mood-chip<?php echo $m === $mood ? ' active' : ''; ?>"><?php echo $e . ' ' . $m; ?></a>
    <?php endforeach; ?>
  </div>

  <div class="room-head">
    <h3><?php echo $moods[$mood] . ' ' . $mood; ?> Room</h3>
    <div class="room-here" id="roomHere"><span class="muted">Connecting…</span></div>
  </div>

  <div class="room-grid">
    <!-- Media wall -->
    <div class="room-media-col">
      <h4>Now in the room 🎬🎵</h4>
      <form id="mediaForm" class="room-add">
        <select name="type">
          <option value="song">🎵 Song</option>
          <option value="movie">🎬 Movie</option>
          <option value="book">📖 Book</option>
        </select>
        <input type="text" name="title" placeholder="Title" required>
        <input type="url" name="url" placeholder="Paste a YouTube link (plays here) or any URL" required>
        <button type="submit">Add</button>
      </form>
      <div id="mediaWall" class="media-wall"><p class="muted">Loading…</p></div>
    </div>

    <!-- Chat -->
    <div class="room-chat-col">
      <h4>Room chat 💬</h4>
      <div id="chatBox" class="chat-box"><p class="muted">Loading…</p></div>
      <form id="chatForm" class="chat-form">
        <input type="text" id="chatInput" placeholder="Say something kind…" autocomplete="off" required>
        <button type="submit">Send</button>
      </form>
    </div>
  </div>
</div>

<!-- Player modal -->
<div id="playerOverlay" class="player-overlay" hidden>
  <div class="player-box">
    <button type="button" class="player-close" aria-label="Close">✕</button>
    <div id="playerHolder"></div>
  </div>
</div>

<script src="assets/app.js"></script>
<script>
(function () {
  var MOOD = <?php echo json_encode($mood); ?>;
  var API = "rooms.php?api=";
  var meName = <?php echo json_encode($_SESSION['full_name'] ?? 'You'); ?>;

  function esc(s){ var d=document.createElement("div"); d.textContent=s==null?"":s; return d.innerHTML; }
  function ava(name, avatar){
    if (avatar && avatar.indexOf("e:")===0) return "<span class='avatar-pic emoji' style='width:26px;height:26px;font-size:14px'>"+esc(avatar.slice(2))+"</span>";
    if (avatar && avatar.indexOf("f:")===0) return "<span class='avatar-pic' style='width:26px;height:26px'><img src='"+esc(avatar.slice(2))+"'></span>";
    return "<span class='avatar-pic initial' style='width:26px;height:26px;font-size:13px'>"+esc((name||"?").charAt(0).toUpperCase())+"</span>";
  }
  function ytId(url){ var m=(url||"").match(/(?:youtu\.be\/|[?&]v=|\/embed\/|\/shorts\/)([\w-]{11})/); return m?m[1]:null; }
  var typeEmoji = { song:"🎵", movie:"🎬", book:"📖" };

  function render(data){
    // presence
    var here = document.getElementById("roomHere");
    if (data.here && data.here.length){
      here.innerHTML = "<span class='here-dot'></span>" + data.here.length + " here now " +
        data.here.slice(0,6).map(function(u){ return ava(u.user_name,u.avatar); }).join("");
    } else here.innerHTML = "<span class='muted'>You're the first one here 🌸</span>";

    // media wall
    var wall = document.getElementById("mediaWall");
    if (!data.media || !data.media.length) wall.innerHTML = "<p class='muted'>No media yet — add a song or movie above! 🎶</p>";
    else wall.innerHTML = data.media.map(function(m){
      var yt = ytId(m.url);
      var thumb = yt ? "<img class='mw-thumb' src='https://img.youtube.com/vi/"+yt+"/mqdefault.jpg' alt=''>" : "<div class='mw-thumb mw-noimg'>"+(typeEmoji[m.media_type]||"🔗")+"</div>";
      return "<div class='mw-card' data-url='"+esc(m.url)+"' data-yt='"+(yt||"")+"'>"+thumb+
        "<div class='mw-info'><div class='mw-title'>"+(typeEmoji[m.media_type]||"")+" "+esc(m.title)+"</div>"+
        "<div class='mw-by muted'>added by "+esc(m.user_name||"someone")+"</div>"+
        "<span class='mw-play'>▶ "+(yt?"Play here":"Open")+"</span></div></div>";
    }).join("");

    // chat
    var box = document.getElementById("chatBox");
    var atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 40;
    box.innerHTML = (data.messages||[]).map(function(c){
      return "<div class='chat-msg'>"+ava(c.user_name,c.avatar)+"<div><span class='chat-name'>"+esc(c.user_name||"Member")+"</span> "+esc(c.message)+"</div></div>";
    }).join("");
    if (atBottom) box.scrollTop = box.scrollHeight;
  }

  function poll(){ fetch(API+"poll&mood="+encodeURIComponent(MOOD)).then(function(r){return r.json();}).then(render).catch(function(){}); }

  document.getElementById("chatForm").addEventListener("submit", function(e){
    e.preventDefault();
    var inp = document.getElementById("chatInput"); var v = inp.value.trim(); if(!v) return;
    var fd = new FormData(); fd.append("message", v); inp.value="";
    fetch(API+"send&mood="+encodeURIComponent(MOOD), {method:"POST", body:fd}).then(poll);
  });
  document.getElementById("mediaForm").addEventListener("submit", function(e){
    e.preventDefault();
    var fd = new FormData(this);
    fetch(API+"media&mood="+encodeURIComponent(MOOD), {method:"POST", body:fd}).then(function(){ e.target.reset(); poll(); });
  });

  // play/open media
  var overlay = document.getElementById("playerOverlay"), holder = document.getElementById("playerHolder");
  document.getElementById("mediaWall").addEventListener("click", function(e){
    var card = e.target.closest(".mw-card"); if(!card) return;
    var yt = card.getAttribute("data-yt"), url = card.getAttribute("data-url");
    if (yt){ holder.innerHTML = "<iframe width='100%' height='100%' src='https://www.youtube.com/embed/"+yt+"?autoplay=1' frameborder='0' allow='autoplay; encrypted-media' allowfullscreen></iframe>"; overlay.hidden=false; }
    else window.open(url, "_blank", "noopener");
  });
  function closePlayer(){ overlay.hidden=true; holder.innerHTML=""; }
  document.querySelector(".player-close").addEventListener("click", closePlayer);
  overlay.addEventListener("click", function(e){ if(e.target===overlay) closePlayer(); });
  document.addEventListener("keydown", function(e){ if(e.key==="Escape") closePlayer(); });

  poll(); setInterval(poll, 4000);
})();
</script>
</body>
</html>
