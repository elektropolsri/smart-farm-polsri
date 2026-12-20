from pathlib import Path
from itertools import product
import argparse
import re
import numpy as np
import pandas as pd

try:
    import mysql.connector
except ImportError:
    mysql = None

ROOT = Path(__file__).resolve().parent
HARA = ["N", "P", "K"]
PUPUK = ["Urea", "SP-36", "KCl"]
LABEL = ["Sangat Rendah", "Rendah", "Normal", "Tinggi", "Sangat Tinggi"]
OUT = ["Jangan Ditambahkan", "Tidak Perlu Ditambahkan", "Berikan"]

# Batas rentang NPK disesuaikan dengan rb pupuk kelapa.xlsx (N memakai 80, P memakai 35, K memakai 60)
BATAS = np.array([
    [0, 10, 20, 50, 80],
    [0, 10, 15, 25, 35],
    [0, 10, 20, 40, 60],
], dtype=float)

# Domain defuzzifikasi 0 - 1 dengan 3 himpunan output:
# 0: Jangan Ditambahkan | 1: Tidak Perlu Ditambahkan | 2: Berikan
Z = np.linspace(0, 1, 1001)
MF_OUT = np.array([
    np.maximum(1 - 2 * Z, 0),
    1 - np.abs(2 * Z - 1),
    np.maximum(2 * Z - 1, 0),
])

TRAPZ_FN = np.trapezoid if hasattr(np, "trapezoid") else np.trapz


def baca_ek(path):
    df = pd.read_excel(path)
    aturan = {}
    audit = []

    for i, r in df.iterrows():
        kondisi = [s.strip() for s in str(r["Kondisi IF (NPK)"]).split(" AND ")]
        key = tuple(LABEL.index(s.split(" ", 1)[1]) for s in kondisi)
        if len(key) != 3 or key in aturan:
            raise ValueError(f"Aturan duplikat/tidak lengkap pada baris {i + 1}")

        teks_pupuk = [t.strip() for t in str(r["Nama Jenis Pupuk"]).split(";")]
        hasil = []
        for p, t in zip(PUPUK, teks_pupuk):
            if not t.startswith(p):
                raise ValueError(f"Urutan pupuk salah pada aturan {i + 1}: {t}")
            t_low = t.lower()
            if "jangan ditambahkan" in t_low:
                hasil.append(0)
            elif "tidak perlu ditambahkan" in t_low:
                hasil.append(1)
            elif "(untuk" in t_low or "berikan" in t_low:
                hasil.append(2)
            else:
                hasil.append(-1)

        if len(hasil) != 3 or -1 in hasil:
            raise ValueError(f"Output EK tidak dikenal pada aturan {i + 1}: {r['Nama Jenis Pupuk']}")

        rentang = str(r["Kondisi IF (Nilai Sensor)"]).split(" AND ")
        if len(rentang) != 3:
            raise ValueError(f"Klausa rentang tidak lengkap pada aturan {i + 1}")

        for j, (k, t) in enumerate(zip(key, rentang)):
            b = BATAS[j]
            h = HARA[j]
            expected = [
                f"0\u2264{h}<{b[1]:g}",
                f"{b[1]:g}\u2264{h}\u2264{b[2]:g}",
                f"{b[2]:g}<{h}\u2264{b[3]:g}",
                f"{b[3]:g}<{h}\u2264{b[4]:g}",
                f"{h}>{b[4]:g}",
            ][k]
            actual = re.sub(r"\s|\*|mg/kg", "", t)
            if actual != expected:
                raise ValueError(f"Rentang EK berbeda pada aturan {i + 1}: {actual} != {expected}")

        aturan[key] = tuple(hasil)
        audit.append({
            "Rule": i + 1,
            **dict(zip(HARA, [LABEL[k] for k in key])),
            **dict(zip(PUPUK, [OUT[k] for k in hasil])),
            "Sesuai pemetaan kategori": tuple(hasil) == tuple([2, 2, 1, 0, 0][k] for k in key),
        })

    if set(aturan) != set(product(range(5), repeat=3)):
        raise ValueError("EK harus memiliki 125 kombinasi unik")

    return aturan, pd.DataFrame(audit)


def derajat(x, j, proporsi=0.1):
    b = BATAS[j]
    w = np.diff(b)
    d = proporsi * np.minimum(w, np.r_[w[1:], w[-1]])
    naik = np.clip((x - (b[1:] - d)) / (2 * d), 0, 1)
    return np.r_[1 - naik[0], naik[:-1] - naik[1:], naik[-1]]


def kategori_tegas(x, j):
    b = BATAS[j]
    return 0 if x < b[1] else 1 if x <= b[2] else 2 if x <= b[3] else 3 if x <= b[4] else 4


def inferensi(npk, aturan, proporsi=0.1):
    """Inferensi Fuzzy Mamdani dengan defuzzifikasi centroid pada domain [0, 1]."""
    if not 0 < proporsi < 0.5 or len(npk) != 3 or not np.all(np.isfinite(npk)) or min(npk) < 0:
        raise ValueError("Input/proporsi tidak valid")

    mu = [derajat(x, j, proporsi) for j, x in enumerate(npk)]
    tinggi = np.zeros((3, 3))
    aktif = 0

    for key, output in aturan.items():
        alpha = min(mu[j][k] for j, k in enumerate(key))
        if alpha > 0:
            aktif += 1
            for j, k in enumerate(output):
                tinggi[j, k] = max(tinggi[j, k], alpha)

    skor = []
    keputusan = []
    for j in range(3):
        agg = np.max(np.minimum(tinggi[j, :, None], MF_OUT), axis=0)
        luas = TRAPZ_FN(agg, Z)
        if luas <= 0:
            raise ValueError("Agregasi kosong")
        z = float(TRAPZ_FN(Z * agg, Z) / luas)
        skor.append(round(z, 4))

        m = np.array([max(1 - 2 * z, 0), 1 - np.abs(2 * z - 1), max(2 * z - 1, 0)])
        idx = np.flatnonzero(np.isclose(m, m.max(), atol=1e-8, rtol=0))
        keputusan.append(OUT[idx[0]] if len(idx) == 1 else "Perlu Pemeriksaan")

    return skor, keputusan, aktif, any(np.count_nonzero(m > 1e-12) > 1 for m in mu)


def simpan_ke_database(rows_db, host="127.0.0.1", user="root", password="", database="db_agrisense"):
    """Simpan hasil olahan Kelapa ke tabel sensor_readings agar terbaca di rekomendasi.php."""
    if mysql is None:
        raise ImportError("Library mysql-connector-python belum terinstal. Jalankan: pip install mysql-connector-python")

    conn = mysql.connector.connect(
        host=host,
        user=user,
        password=password,
        database=database
    )
    cursor = conn.cursor()
    cursor.execute("SHOW COLUMNS FROM sensor_readings")
    existing_cols = {col[0] for col in cursor.fetchall()}

    cursor.execute("DELETE FROM sensor_readings WHERE tanaman = %s", ("Kelapa",))

    candidate_cols = [
        "sensor_code", "tanaman", "lokasi",
        "n_val", "p_val", "k_val", "ph_val",
        "skor_n", "skor_p", "skor_k",
        "kategori_n", "kategori_p", "kategori_k",
        "rekomendasi_teks", "created_at"
    ]
    insert_cols = [c for c in candidate_cols if c in existing_cols]
    placeholders = ", ".join(["%s"] * len(insert_cols))
    sql = f"INSERT INTO sensor_readings ({', '.join(insert_cols)}) VALUES ({placeholders})"

    values = [
        tuple(
            r.get("lokasi", "Kelapa") if c == "lokasi"
            else (r.get("ph_val", 0.0) if c == "ph_val" else r.get(c))
            for c in insert_cols
        )
        for r in rows_db
    ]
    cursor.executemany(sql, values)
    conn.commit()
    inserted_count = cursor.rowcount
    cursor.close()
    conn.close()
    return inserted_count


def main():
    p = argparse.ArgumentParser(description="Fuzzy Mamdani Kelapa (Defuzzifikasi 0-1) + Auto-Sync DB")
    p.add_argument("--sensor", type=Path, default=ROOT / "data kelapa.xlsx")
    p.add_argument("--ek", type=Path, default=ROOT / "rb pupuk kelapa.xlsx")
    p.add_argument("--maks", nargs=3, type=float)
    p.add_argument("--nol-invalid", action="store_true")
    p.add_argument("--output", type=Path, default=ROOT / "hasil_fuzzy_kelapa_v6_data_baru.xlsx")
    p.add_argument("--no-db", action="store_true", help="Lewati penyimpanan ke MySQL")
    a = p.parse_args()

    if a.maks and (not np.all(np.isfinite(a.maks)) or np.any(np.array(a.maks) <= BATAS[:, -1] * 1.1)):
        raise ValueError("Batas maksimum harus mencakup transisi ST")

    aturan, audit = baca_ek(a.ek)
    df = pd.read_excel(a.sensor, sheet_name="Sheet1", header=3).rename(columns={
        "Unnamed: 0": "No",
        "Unnamed: 1": "Timestamp",
        **{f"{h} (mg/kg)": h for h in HARA},
    })

    num = df[HARA].apply(pd.to_numeric, errors="coerce")
    valid = np.isfinite(num).all(axis=1) & (num >= 0).all(axis=1)
    if a.maks:
        valid &= (num <= a.maks).all(axis=1)
    if a.nol_invalid:
        valid &= (num != 0).all(axis=1)

    q1 = num.quantile(0.25)
    q3 = num.quantile(0.75)
    upper = q3 + 1.5 * (q3 - q1)

    rows = []
    rows_db = []
    sens = []
    baseline = {}

    for prop in [0.1, 0.05, 0.15, 0.2]:
        matches = total = changes = 0
        tegas_match = tegas_total = 0

        for i, r in df.iterrows():
            x = num.loc[i].to_numpy(float)
            if not valid.loc[i]:
                if prop == 0.1:
                    rows.append({**r.to_dict(), "Status": "Tidak diproses", "Rekomendasi": "Tidak tersedia"})
                continue

            skor, dec, aktif, trans = inferensi(x, aturan, prop)
            ref = [OUT[k] for k in aturan[tuple(kategori_tegas(v, j) for j, v in enumerate(x))]]
            cocok = [d == e for d, e in zip(dec, ref)]
            matches += sum(cocok)
            total += 3
            if not trans:
                tegas_match += sum(cocok)
                tegas_total += 3

            if prop == 0.1:
                baseline[i] = dec
                flags = [f"{h} nol" for h, v in zip(HARA, x) if v == 0] + [
                    f"{h} di atas IQR" for h, v in zip(HARA, x) if v > upper[h]
                ]
                rec = ", ".join(p for p, d in zip(PUPUK, dec) if d == "Berikan") or "Tidak ada pupuk yang perlu ditambahkan"
                if "Perlu Pemeriksaan" in dec:
                    rec = "Perlu pemeriksaan; " + rec if any(d == "Berikan" for d in dec) else "Perlu pemeriksaan"

                row_out = {
                    **r.to_dict(),
                    "Status": "Diproses offline",
                    "Catatan": "; ".join(flags),
                    "Daerah transisi": trans,
                    "Aturan aktif": aktif,
                    "Rekomendasi": rec,
                }
                for j, pupuk in enumerate(PUPUK):
                    row_out.update({
                        f"Skor {pupuk} (0-1)": skor[j],
                        f"Keputusan {pupuk}": dec[j],
                        f"EK {pupuk}": ref[j],
                        f"Sesuai {pupuk}": cocok[j],
                    })
                rows.append(row_out)

                ts_parsed = pd.to_datetime(r.get("Timestamp"), errors="coerce")
                created_at_str = ts_parsed.strftime("%Y-%m-%d %H:%M:%S") if pd.notna(ts_parsed) else pd.Timestamp.now().strftime("%Y-%m-%d %H:%M:%S")

                rows_db.append({
                    "sensor_code": "Sensor Soil 1",
                    "tanaman": "Kelapa",
                    "n_val": round(float(x[0]), 2),
                    "p_val": round(float(x[1]), 2),
                    "k_val": round(float(x[2]), 2),
                    "skor_n": round(float(skor[0]), 4),
                    "skor_p": round(float(skor[1]), 4),
                    "skor_k": round(float(skor[2]), 4),
                    "kategori_n": dec[0],
                    "kategori_p": dec[1],
                    "kategori_k": dec[2],
                    "rekomendasi_teks": rec,
                    "created_at": created_at_str,
                })
            else:
                changes += sum(d != e for d, e in zip(dec, baseline[i]))

        sens.append({
            "Transisi (%)": prop * 100,
            "Keputusan diuji": total,
            "Sesuai EK": matches,
            "Konsistensi (%)": round(100 * matches / total, 2) if total else None,
            "Perubahan vs 10%": changes,
            "Keputusan nontransisi": tegas_total,
            "Sesuai nontransisi": tegas_match,
        })

    if len(rows_db) >= 3:
        rows_db[-3]["sensor_code"] = "Sensor Soil 1"
        rows_db[-2]["sensor_code"] = "Sensor Soil 2"
        rows_db[-1]["sensor_code"] = "Sensor Soil 3"

    hasil = pd.DataFrame(rows)
    sensitivitas = pd.DataFrame(sens).sort_values("Transisi (%)")

    manual = []
    for x, ref in [([2, 3, 8], [5 / 6] * 3), ([5, 20, 50], [5 / 6, 0.5, 1 / 6]), ([35, 20, 30], [0.5] * 3), ([90, 45, 80], [1 / 6] * 3)]:
        skor, dec, _, _ = inferensi(x, aturan)
        for j, pupuk in enumerate(PUPUK):
            manual.append({
                "N": x[0], "P": x[1], "K": x[2],
                "Pupuk": pupuk,
                "Manual analitik": round(ref[j], 4),
                "Program": skor[j],
                "Selisih": round(abs(ref[j] - skor[j]), 4),
                "Lulus toleransi 0.001": abs(ref[j] - skor[j]) <= 0.001,
                "Keputusan": dec[j],
            })

    ring = pd.DataFrame({
        "Keterangan": [
            "Data awal", "Diproses offline", "Tidak diproses",
            "Aturan unik", "Aturan sesuai pemetaan", "Rentang defuzzifikasi",
            "Kebijakan nol", "Catatan",
        ],
        "Nilai": [
            len(df), int(valid.sum()), int((~valid).sum()),
            len(aturan), int(audit["Sesuai pemetaan kategori"].sum()), "0.00 - 1.00 (Centroid)",
            "Ditolak" if a.nol_invalid else "Ditandai, tetap simulasi",
            "IQR hanya penanda; bukan validasi agronomis",
        ],
    })

    with pd.ExcelWriter(a.output, engine="openpyxl") as writer:
        for name, table in [
            ("Ringkasan", ring),
            ("Hasil Fuzzy", hasil),
            ("Audit 125 Aturan", audit),
            ("Sensitivitas", sensitivitas),
            ("Uji Manual", pd.DataFrame(manual)),
            ("Statistik NPK", num.describe().reset_index()),
            ("Batas IQR", upper.rename("Batas atas").reset_index()),
        ]:
            table.to_excel(writer, sheet_name=name, index=False)
            ws = writer.sheets[name]
            ws.freeze_panes = "A2"
            ws.auto_filter.ref = ws.dimensions
            for col in ws.columns:
                ws.column_dimensions[col[0].column_letter].width = min(
                    65, max(14, max(len(str(c.value or "")) for c in col) + 2)
                )

    print(ring.to_string(index=False))
    print("\n", sensitivitas.to_string(index=False))
    print("\nFile tersimpan:", a.output)

    if not a.no_db and rows_db:
        total_masuk = simpan_ke_database(rows_db)
        print(f"Berhasil menyimpan {total_masuk} baris data Kelapa ke tabel sensor_readings (db_agrisense).")


if __name__ == "__main__":
    main()
