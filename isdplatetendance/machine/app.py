# app.py
import re
import cv2
import numpy as np

from fastapi import FastAPI, UploadFile, File
from fastapi.middleware.cors import CORSMiddleware

from ultralytics.yolo.engine.model import YOLO
import easyocr


app = FastAPI()

# CORS (OK for local dev; restrict in production)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Load models once
detector = YOLO("lp_detector.pt")
reader = easyocr.Reader(["en"], gpu=False)


def clean_plate_text(s: str) -> str:
    return re.sub(r"[^A-Z0-9]", "", (s or "").upper())


@app.get("/")
def root():
    return {"ok": True, "message": "ALPR API running. Use POST /read-plate"}


@app.post("/read-plate")
async def read_plate(file: UploadFile = File(...)):
    # Read uploaded image bytes
    data = await file.read()
    if not data:
        return {"ok": False, "error": "Empty upload"}

    # Decode to OpenCV image
    img = cv2.imdecode(np.frombuffer(data, np.uint8), cv2.IMREAD_COLOR)
    if img is None:
        return {"ok": False, "error": "Invalid image"}

    # Detect license plate
    pred = detector(img)[0]
    boxes = pred.boxes
    if boxes is None or len(boxes) == 0:
        return {"ok": True, "plate": None, "message": "No plate detected"}

    # Pick the best box by confidence
    best_box = max(boxes, key=lambda b: float(b.conf[0]))
    x1, y1, x2, y2 = map(int, best_box.xyxy[0].tolist())

    # Crop safely
    h, w = img.shape[:2]
    x1, y1 = max(0, x1), max(0, y1)
    x2, y2 = min(w, x2), min(h, y2)
    crop = img[y1:y2, x1:x2]

    if crop.size == 0:
        return {"ok": True, "plate": None, "message": "Empty crop"}

    # Preprocess for OCR
    crop = cv2.resize(crop, None, fx=2, fy=2, interpolation=cv2.INTER_CUBIC)
    gray = cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY)
    gray = cv2.bilateralFilter(gray, 9, 75, 75)
    thr = cv2.adaptiveThreshold(
        gray,
        255,
        cv2.ADAPTIVE_THRESH_GAUSSIAN_C,
        cv2.THRESH_BINARY,
        35,
        7,
    )

    # OCR (renamed variable to avoid "ocr not defined" confusion)
    ocr_results = reader.readtext(
        thr,
        detail=1,
        allowlist="ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789",
        paragraph=False,
    )

    if not ocr_results:
        return {
            "ok": True,
            "plate": None,
            "detector_confidence": float(best_box.conf[0]),
            "box_xyxy": [x1, y1, x2, y2],
            "message": "No text found",
        }

    # Pick best OCR result by confidence
    best_ocr = max(ocr_results, key=lambda x: float(x[2]))
    plate_raw = best_ocr[1]
    plate = clean_plate_text(plate_raw)

    return {
        "ok": True,
        "plate": plate if plate else None,
        "plate_raw": plate_raw,
        "detector_confidence": float(best_box.conf[0]),
        "ocr_confidence": float(best_ocr[2]),
        "box_xyxy": [x1, y1, x2, y2],
    }