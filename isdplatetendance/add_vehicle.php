<?php
session_start();
include "db.php";

$employees = mysqli_query($conn, "SELECT * FROM employees");

if (isset($_POST['add'])) {
    $emp = $_POST['employee_id'];
    $plate = $_POST['plate_number'];
    $color = $_POST['color'];

    $q = "INSERT INTO vehicles(employee_id, plate_number, color)
          VALUES ($emp, '$plate', '$color')";
    mysqli_query($conn, $q);

    echo "<p class='success'>Vehicle Added!</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?time=<?php echo time();?>">
    <title>Add Vehicle</title>
    <style>
      .camBox{
        display: none;
        margin-top: 20px;
        padding: 20px;
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        background: white;
      }
      
      .camBox.active {
        display: block;
      }
      
      #video {
        width: 100%;
        max-width: 600px;
        border-radius: 12px;
        border: 2px solid #e2e8f0;
        background: #000;
        margin-bottom: 16px;
        display: block;
      }
      
      .camRow {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        margin-top: 16px;
      }
      
      .camBtn {
        padding: 10px 16px;
        border-radius: 10px;
        border: none;
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: white;
        font-weight: 700;
        cursor: pointer;
        font-size: 14px;
        transition: var(--transition);
      }
      
      .camBtn:hover {
        background: linear-gradient(135deg, #334155, #1e293b);
        transform: translateY(-2px);
      }
      
      .camBtn.primary {
        background: var(--primary);
      }
      
      .camBtn.primary:hover {
        background: var(--primary-hover);
      }
      
      .camBtn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
      }
    </style>
</head>
<body>

<h2 class="title">🚗 Add Vehicle</h2>

<?php if (isset($_POST['add'])) { ?>
  <div class="success">✓ Vehicle added successfully!</div>
<?php } ?>

<form method="POST">
    <label for="employee_id">Select Employee</label>
    <select id="employee_id" name="employee_id" required>
        <option value="">-- Choose an employee --</option>
        <?php 
        $employees = mysqli_query($conn, "SELECT * FROM employees ORDER BY full_name");
        while($e = mysqli_fetch_assoc($employees)) { 
        ?>
            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['full_name']) ?></option>
        <?php } ?>
    </select>

    <label for="plate_number">License Plate Number</label>

    <!-- Plate input + camera button -->
    <div class="fortheplate">
        <input id="plate_number" type="text" name="plate_number" placeholder="e.g., ABC-1234" required>
        <button id="scanBtn" type="button" title="Open camera & scan plate">📷</button>
    </div>

    <small id="scanStatus" style="color: var(--muted); font-style: italic;"></small>

    <!-- Live camera area -->
    <div class="camBox" id="camBox">
      <video id="video" autoplay playsinline></video>
      <canvas id="canvas" style="display:none;"></canvas>

      <div class="camRow">
        <button id="startCam" type="button" class="camBtn primary">▶️ Start Camera</button>
        <button id="stopCam" type="button" class="camBtn" disabled>⏹️ Stop</button>

        <label style="display: flex; gap: 8px; align-items: center; font-weight: 600;">
          <input type="checkbox" id="autoScan" checked>
          Auto Scan
        </label>

        <span class="pill">Plate: <strong id="plateLive">—</strong></span>
        <span class="pill">Status: <strong id="apiState">idle</strong></span>
      </div>
    </div>

    <label for="color">Vehicle Color</label>
    <input id="color" type="text" name="color" placeholder="e.g., Blue, Silver, Black" required>

    <button type="submit" name="add">💾 Add Vehicle</button>
</form>

<div style="text-align: center; margin-top: 30px;">
    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
</div>

<script>
  const API_URL = "http://localhost:8000/read-plate";

  const scanBtn = document.getElementById("scanBtn");
  const plateInput = document.getElementById("plate_number");
  const scanStatus = document.getElementById("scanStatus");

  const camBox = document.getElementById("camBox");
  const video = document.getElementById("video");
  const canvas = document.getElementById("canvas");
  const startCamBtn = document.getElementById("startCam");
  const stopCamBtn = document.getElementById("stopCam");
  const autoScan = document.getElementById("autoScan");
  const plateLive = document.getElementById("plateLive");
  const apiState = document.getElementById("apiState");

  let stream = null;
  let timer = null;
  let busy = false;
  let lastPlate = "";
  let lastHitAt = 0;

  scanBtn.addEventListener("click", () => {
    camBox.classList.toggle("active");
    if (camBox.classList.contains("active")) {
      scanStatus.textContent = "📷 Click 'Start Camera' to begin scanning.";
    } else {
      scanStatus.textContent = "";
    }
  });

  async function startCamera() {
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: "environment" },
        audio: false
      });
      video.srcObject = stream;

      startCamBtn.disabled = true;
      stopCamBtn.disabled = false;

      apiState.textContent = "active";
      scanStatus.textContent = "✅ Camera started - point at license plate.";

      startLoop();
    } catch (e) {
      scanStatus.textContent = "❌ Camera error: " + e.message;
      apiState.textContent = "error";
    }
  }

  function stopCamera() {
    if (timer) { clearInterval(timer); timer = null; }
    if (stream) {
      stream.getTracks().forEach(t => t.stop());
      stream = null;
    }
    startCamBtn.disabled = false;
    stopCamBtn.disabled = true;
    apiState.textContent = "stopped";
    scanStatus.textContent = "⏹️ Camera stopped.";
  }

  function startLoop() {
    if (timer) clearInterval(timer);
    timer = setInterval(async () => {
      if (!autoScan.checked) return;
      await scanFrame();
    }, 900);
  }

  async function scanFrame() {
    if (!stream || busy) return;

    const now = Date.now();
    if (now - lastHitAt < 800) return;

    busy = true;
    apiState.textContent = "scanning...";

    try {
      const w = video.videoWidth || 1280;
      const h = video.videoHeight || 720;

      canvas.width = w;
      canvas.height = h;

      const ctx = canvas.getContext("2d");
      ctx.drawImage(video, 0, 0, w, h);

      const blob = await new Promise(resolve => canvas.toBlob(resolve, "image/jpeg", 0.85));
      const form = new FormData();
      form.append("file", blob, "frame.jpg");

      const res = await fetch(API_URL, { method: "POST", body: form });
      const data = await res.json();

      if (data.ok && data.plate) {
        plateLive.textContent = data.plate;

        if (data.plate !== lastPlate) {
          lastPlate = data.plate;
          plateInput.value = data.plate;
          scanStatus.textContent = "✅ Plate detected: " + data.plate;
        }

        lastHitAt = Date.now();
      } else {
        apiState.textContent = "no plate";
      }

      apiState.textContent = "ready";
    } catch (e) {
      apiState.textContent = "API error";
      scanStatus.textContent = "⚠️ API Error. Ensure FastAPI is running.";
      console.error(e);
    } finally {
      busy = false;
    }
  }

  startCamBtn.addEventListener("click", startCamera);
  stopCamBtn.addEventListener("click", stopCamera);

  autoScan.addEventListener("change", () => {
    scanStatus.textContent = autoScan.checked ? "🔄 Auto scan ON" : "⏸️ Auto scan OFF";
  });
</script>

</body>
</html>
