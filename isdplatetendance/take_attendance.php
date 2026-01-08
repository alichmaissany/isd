<?php
session_start();
include "db.php";

/*
  This page:
  - Opens the camera
  - Sends frames to FastAPI to read plate
  - Shows detected plate
  - Saves attendance by plate (you can customize lookup)
*/

// Optional: if you want to map plate -> employee automatically, you can query vehicles table.
// We'll just keep employee select for now.
$employees = mysqli_query($conn, "SELECT * FROM employees");

// Handle attendance save (posted by JS)
if (isset($_POST['save_by_plate'])) {
    $plate = mysqli_real_escape_string($conn, $_POST['plate_number'] ?? '');
    $status = mysqli_real_escape_string($conn, $_POST['status'] ?? 'Present');

    // Find vehicle by plate (adjust table/columns if different)
    $veh = mysqli_query($conn, "SELECT * FROM vehicles WHERE plate_number='$plate' LIMIT 1");
    $vehRow = mysqli_fetch_assoc($veh);

    if ($vehRow) {
        $vehicle_id = (int)$vehRow['id'];
        $employee_id = (int)$vehRow['employee_id'];

        $q = "INSERT INTO attendance(employee_id, vehicle_id, date, time_in, status)
              VALUES ($employee_id, $vehicle_id, CURDATE(), CURTIME(), '$status')";
        mysqli_query($conn, $q);

        echo "<p class='success'>Attendance Recorded for plate: <b>$plate</b></p>";
    } else {
        echo "<p class='error'>No vehicle found for plate: <b>$plate</b> (add it first in Vehicles)</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?time=<?php echo time();?>">
    <title>Take Attendance</title>
    <style>
      .attendance-container {
        max-width: 800px;
        margin: 0 auto;
      }

      #plateBig{
        font-size: 32px;
        letter-spacing: 2px;
        font-weight: 800;
        color: #3b82f6;
      }

      .control-panel {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-top: 20px;
      }

      .control-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
      }

      .control-group label {
        font-weight: 700;
        font-size: 13px;
        text-transform: uppercase;
        color: var(--muted);
        margin: 0;
      }

      .control-group select {
        margin-top: 0;
        width: 100%;
      }

      .button-group {
        display: flex;
        gap: 12px;
        margin-top: 20px;
      }

      .button-group button {
        flex: 1;
        margin-top: 0;
      }

      .tip {
        margin-top: 16px;
        padding: 12px 14px;
        background: #f0f9ff;
        border-left: 4px solid #3b82f6;
        border-radius: 8px;
        font-size: 13px;
        color: #0c4a6e;
      }

      @media (max-width: 640px) {
        .control-panel {
          grid-template-columns: 1fr;
        }
      }
    </style>
</head>
<body>

<h2 class="title">📷 Take Attendance</h2>

<div class="attendance-container">
  <div class="cam-wrap">
    <video id="video" autoplay playsinline></video>
    <canvas id="canvas" style="display:none;"></canvas>

    <div class="row">
      <button class="btn" id="startCam" type="button">▶️ Start Camera</button>
      <button class="btn secondary" id="stopCam" type="button" disabled>⏹️ Stop Camera</button>

      <span class="pill">Plate: <span id="plateBig">—</span></span>
      <span class="pill">Status: <strong id="apiStatus">idle</strong></span>
    </div>

    <div class="control-panel">
      <div class="control-group">
        <label for="attStatus">Attendance Status</label>
        <select id="attStatus">
          <option value="Present">✅ Present</option>
          <option value="Absent">❌ Absent</option>
        </select>
      </div>

      <div class="control-group">
        <label>
          <input type="checkbox" id="autoSave" checked>
          <strong>Auto-save on plate detection</strong>
        </label>
      </div>
    </div>

    <div class="button-group">
      <button class="btn" id="saveBtn" type="button">💾 Save Attendance</button>
    </div>

    <p id="hint" class="muted" style="margin-top: 12px;"></p>

    <div class="tip">
      💡 <strong>Tip:</strong> Position the camera so the license plate is large, clear, and centered in the frame for best results.
    </div>

    <!-- Hidden form that submits to PHP to store attendance -->
    <form id="saveForm" method="POST" style="display:none;">
      <input type="hidden" name="save_by_plate" value="1">
      <input type="hidden" name="plate_number" id="plateHidden">
      <input type="hidden" name="status" id="statusHidden">
    </form>
  </div>
</div>

<div style="text-align: center; margin-top: 40px;">
    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
</div>

<script>
  const API_URL = "http://localhost:8000/read-plate";

  const video = document.getElementById("video");
  const canvas = document.getElementById("canvas");
  const startBtn = document.getElementById("startCam");
  const stopBtn = document.getElementById("stopCam");
  const apiStatus = document.getElementById("apiStatus");
  const plateBig = document.getElementById("plateBig");
  const hint = document.getElementById("hint");

  const autoSave = document.getElementById("autoSave");
  const saveBtn = document.getElementById("saveBtn");

  const saveForm = document.getElementById("saveForm");
  const plateHidden = document.getElementById("plateHidden");
  const statusHidden = document.getElementById("statusHidden");
  const attStatus = document.getElementById("attStatus");

  let stream = null;
  let timer = null;
  let busy = false;
  let lastPlate = "";
  let lastSavedAt = 0;

  async function startCamera(){
    try{
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: "environment" },
        audio: false
      });
      video.srcObject = stream;

      startBtn.disabled = true;
      stopBtn.disabled = false;
      apiStatus.textContent = "active";
      hint.textContent = "🔄 Scanning for plates...";

      timer = setInterval(scanFrame, 900);
    }catch(e){
      apiStatus.textContent = "error";
      hint.textContent = "❌ " + String(e);
    }
  }

  function stopCamera(){
    if(timer){ clearInterval(timer); timer = null; }
    if(stream){
      stream.getTracks().forEach(t => t.stop());
      stream = null;
    }
    startBtn.disabled = false;
    stopBtn.disabled = true;
    apiStatus.textContent = "stopped";
    hint.textContent = "";
  }

  async function scanFrame(){
    if(!stream) return;
    if(busy) return;

    const now = Date.now();
    if(now - lastSavedAt < 1500) return;

    busy = true;
    apiStatus.textContent = "scanning";

    try{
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

      if(data.ok && data.plate){
        plateBig.textContent = data.plate;

        if(data.plate !== lastPlate){
          lastPlate = data.plate;
          hint.textContent = "✅ Detected: " + data.plate;

          if(autoSave.checked){
            doSave(data.plate);
          }
        }
      } else {
        apiStatus.textContent = "scanning";
      }

      apiStatus.textContent = "ready";
    } catch(e){
      apiStatus.textContent = "error";
      hint.textContent = "⚠️ API Error. Ensure FastAPI is running on localhost:8000";
    } finally {
      busy = false;
    }
  }

  function doSave(plate){
    const now = Date.now();
    if(now - lastSavedAt < 3000) return;

    lastSavedAt = now;

    plateHidden.value = plate;
    statusHidden.value = attStatus.value;
    saveForm.submit();
  }

  startBtn.addEventListener("click", startCamera);
  stopBtn.addEventListener("click", stopCamera);

  saveBtn.addEventListener("click", () => {
    if(!lastPlate){
      alert("⚠️ No plate detected yet. Please aim the camera at a license plate.");
      return;
    }
    doSave(lastPlate);
  });
</script>

</body>
</html>
