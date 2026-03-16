import argparse, json, os
import cv2
import numpy as np

def vegetation_index_exg(img_bgr: np.ndarray) -> float:
    """
    ExG = 2G - R - B (0..1 aralığına normalize edilmiş skor döndürür)
    """
    b, g, r = cv2.split(img_bgr.astype(np.float32))
    exg = 2 * g - r - b  # geniş aralıklı değer

    # normalize to 0..1 using percentile (robust)
    p1, p99 = np.percentile(exg, (1, 99))
    if p99 - p1 < 1e-6:
        return 0.0
    exg_norm = (exg - p1) / (p99 - p1)
    exg_norm = np.clip(exg_norm, 0, 1)

    # skor = yüksek exg piksel oranı (threshold)
    mask = exg_norm > 0.5
    return float(mask.mean())


def vegetation_index_vari(img_bgr: np.ndarray) -> float:
    """
    VARI = (G - R) / (G + R - B)
    Skor: VARI yüksek piksellerin oranı (0..1)
    """
    b, g, r = cv2.split(img_bgr.astype(np.float32))
    denom = (g + r - b)
    denom = np.where(np.abs(denom) < 1e-6, 1e-6, denom)
    vari = (g - r) / denom

    # robust normalize
    p1, p99 = np.percentile(vari, (1, 99))
    if p99 - p1 < 1e-6:
        return 0.0
    vari_norm = (vari - p1) / (p99 - p1)
    vari_norm = np.clip(vari_norm, 0, 1)

    mask = vari_norm > 0.5
    return float(mask.mean())


def blur_score(img_bgr: np.ndarray) -> float:
    """
    Laplacian variance -> 0..1 score (1 = net)
    """
    gray = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2GRAY)
    lap_var = cv2.Laplacian(gray, cv2.CV_64F).var()

    # mapping (pratik eşikler)
    # <50 çok bulanık, >200 net
    score = (lap_var - 50.0) / (200.0 - 50.0)
    return float(np.clip(score, 0, 1))


def exposure_score(img_bgr: np.ndarray) -> float:
    """
    Çok karanlık / çok parlak piksel oranlarına göre 0..1 score (1 = iyi pozlama)
    """
    gray = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2GRAY)
    dark_ratio = float((gray < 30).mean())
    bright_ratio = float((gray > 225).mean())

    # cezalar: oran arttıkça skor düşer
    penalty = min(1.0, dark_ratio / 0.20) * 0.6 + min(1.0, bright_ratio / 0.10) * 0.4
    score = 1.0 - penalty
    return float(np.clip(score, 0, 1))


def confidence_score(img_bgr: np.ndarray) -> float:
    """
    Genel güven: blur * exposure
    """
    return float(np.clip(blur_score(img_bgr) * exposure_score(img_bgr), 0, 1))

def ensure_dir(p):
    os.makedirs(p, exist_ok=True)

def green_ratio(img_bgr: np.ndarray) -> float:
    hsv = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2HSV)
    # basit yeşil aralığı (demo)
    lower = np.array([35, 40, 40])
    upper = np.array([85, 255, 255])
    mask = cv2.inRange(hsv, lower, upper)
    return float(mask.mean() / 255.0)

def dryness_score(img_bgr: np.ndarray) -> float:
    # demo: yeşil azaldıkça kuruluk artar (0..1)
    g = green_ratio(img_bgr)
    return float(np.clip(1.0 - g, 0.0, 1.0))

def density_score(img_bgr: np.ndarray) -> float:
    # demo: edge yoğunluğu (0..1)
    gray = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2GRAY)
    edges = cv2.Canny(gray, 80, 160)
    return float(edges.mean() / 255.0)

def season_hint(img_bgr: np.ndarray) -> str:
    # demo: renk sıcaklığına göre kaba ipucu
    lab = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2LAB)
    a = lab[:,:,1].mean()
    b = lab[:,:,2].mean()
    # tamamen heuristik
    if b < 130:
        return "kış/soğuk ton"
    if a > 135 and b > 145:
        return "sonbahar/sıcak ton"
    return "ilkbahar-yaz (tahmini)"

def make_overlay(img_bgr: np.ndarray, metrics: dict) -> np.ndarray:
    
    hsv = cv2.cvtColor(img_bgr, cv2.COLOR_BGR2HSV)

    lower_green = np.array([25, 30, 30])
    upper_green = np.array([95, 255, 255])

    veg_mask = cv2.inRange(hsv, lower_green, upper_green)

    kernel = np.ones((5,5), np.uint8)
    veg_mask = cv2.morphologyEx(veg_mask, cv2.MORPH_CLOSE, kernel)
    veg_mask = cv2.morphologyEx(veg_mask, cv2.MORPH_OPEN, kernel)

    overlay = img_bgr.copy()

    overlay[veg_mask > 0] = (0, 255, 0)
    overlay = cv2.addWeighted(img_bgr, 0.7, overlay, 0.3, 0)
    
    h, w = overlay.shape[:2]
    cv2.rectangle(overlay, (10, 10), (w-10, 120), (0,0,0), -1)
    
    txt = [
        f"Canopy(green): {metrics['canopy_coverage']:.3f}",
        f"Dryness:       {metrics['dryness_score']:.3f}",
        f"Density:       {metrics['density_score']:.3f}",
        f"Season:        {metrics['season_hint']}",
    ]
    y = 40
    for line in txt:
        cv2.putText(overlay, line, (20, y), cv2.FONT_HERSHEY_SIMPLEX, 0.7, (255,255,255), 2)
        y += 22
    return overlay

def analyze_image(img_bgr: np.ndarray) -> dict:
    canopy = green_ratio(img_bgr)
    dry = dryness_score(img_bgr)
    dens = density_score(img_bgr)
    season = season_hint(img_bgr)

    exg = vegetation_index_exg(img_bgr)
    vari = vegetation_index_vari(img_bgr)

    b = blur_score(img_bgr)
    e = exposure_score(img_bgr)
    conf = confidence_score(img_bgr)

    return {
        "canopy_coverage": canopy,
        "dryness_score": dry,
        "density_score": dens,
        "season_hint": season,

        "vegetation_index_exg": exg,
        "vegetation_index_vari": vari,

        "blur_score": b,
        "exposure_score": e,
        "confidence": conf
    }

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--input", required=True)
    ap.add_argument("--outdir", required=True)
    ap.add_argument("--type", required=True, choices=["image","video"])
    ap.add_argument("--sample_every", type=int, default=2)
    args = ap.parse_args()

    out_overlays = os.path.join(args.outdir, "overlays")
    out_frames = os.path.join(args.outdir, "frames")
    ensure_dir(out_overlays); ensure_dir(out_frames)

    if args.type == "image":
        img = cv2.imread(args.input)
        if img is None:
            print(json.dumps({"error":"image_read_failed"}))
            return
        metrics = analyze_image(img)
        ov = make_overlay(img, metrics)
        base = os.path.splitext(os.path.basename(args.input))[0]
        ov_path = os.path.join(out_overlays, f"{base}_overlay.jpg")
        cv2.imwrite(ov_path, ov)

        # Web path: public/upload.php bu alanı kullanıyor
        metrics["overlay_web_path"] = f"/sky_demo/results/overlays/{os.path.basename(ov_path)}"
        print(json.dumps(metrics, ensure_ascii=False))
        return

    # video
    cap = cv2.VideoCapture(args.input)
    if not cap.isOpened():
        print(json.dumps({"error":"video_open_failed"}))
        return

    fps = cap.get(cv2.CAP_PROP_FPS) or 25.0
    step = int(max(1, round(fps * args.sample_every)))
    idx = 0
    collected = []

    first_overlay_web = None

    while True:
        ok, frame = cap.read()
        if not ok:
            break
        if idx % step == 0:
            metrics = analyze_image(frame)
            collected.append(metrics)

            # ilk örnek frame overlay üret (demo için yeterli)
            if first_overlay_web is None:
                ov = make_overlay(frame, metrics)
                base = os.path.splitext(os.path.basename(args.input))[0]
                ov_path = os.path.join(out_overlays, f"{base}_overlay.jpg")
                cv2.imwrite(ov_path, ov)
                first_overlay_web = f"/sky_demo/results/overlays/{os.path.basename(ov_path)}"

        idx += 1

    cap.release()

    if not collected:
        print(json.dumps({"error":"no_frames_analyzed"}))
        return

    # ortalama
    canopy = float(np.mean([m["canopy_coverage"] for m in collected]))
    dry = float(np.mean([m["dryness_score"] for m in collected]))
    dens = float(np.mean([m["density_score"] for m in collected]))

    result = {
        "canopy_coverage": canopy,
        "dryness_score": dry,
        "density_score": dens,
        "season_hint": "video_aggregate",
        "frames_analyzed": len(collected),
        "overlay_web_path": first_overlay_web
    }
    print(json.dumps(result, ensure_ascii=False))

if __name__ == "__main__":
    main()