
import argparse
import json
import math
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent


def hitung_rekomendasi(tanaman, n, p, k):
    tanaman = tanaman.lower().strip()
    npk = [n, p, k]

    # Validasi nilai NPK
    if not all(math.isfinite(x) and x >= 0 for x in npk):
        raise ValueError("Nilai NPK harus valid dan tidak negatif")

    # Pilih algoritma berdasarkan tanaman
    if tanaman == "karet":
        import fuzzy_karet_v6_laragon as fuzzy

        rule_file = ROOT / "rb pupuk karet.xlsx"

    elif tanaman == "kelapa":
        import fuzzy_kelapa_v6_data_baru as fuzzy

        rule_file = ROOT / "rb pupuk kelapa.xlsx"

    else:
        raise ValueError("Jenis tanaman tidak tersedia")

    # Membaca rule base asli
    aturan, audit = fuzzy.baca_ek(rule_file)

    # Menjalankan Fuzzy Mamdani asli
    skor, keputusan, aktif, transisi = fuzzy.inferensi(
        npk, aturan, 0.1
    )

    # Menentukan kategori NPK
    kategori = [
        fuzzy.LABEL[fuzzy.kategori_tegas(x, j)]
        for j, x in enumerate(npk)
    ]

    # Menyiapkan hasil untuk Laravel
    return {
        "success": True,
        "tanaman": tanaman.capitalize(),
        "metode": "Fuzzy Mamdani",
        "jumlah_aturan": len(aturan),
        "aturan_aktif": int(aktif),
        "transisi": bool(transisi),
        "npk": {
            "N": float(n),
            "P": float(p),
            "K": float(k)
        },
        "kategori": {
            "N": kategori[0],
            "P": kategori[1],
            "K": kategori[2]
        },
        "skor": {
            "N": round(float(skor[0]), 4),
            "P": round(float(skor[1]), 4),
            "K": round(float(skor[2]), 4)
        },
        "rekomendasi": {
            "Urea": keputusan[0],
            "SP-36": keputusan[1],
            "KCl": keputusan[2]
        }
    }


def main():
    parser = argparse.ArgumentParser()

    parser.add_argument(
        "--tanaman",
        required=True,
        choices=["karet", "kelapa"]
    )

    parser.add_argument("--n", required=True, type=float)
    parser.add_argument("--p", required=True, type=float)
    parser.add_argument("--k", required=True, type=float)

    args = parser.parse_args()

    try:
        hasil = hitung_rekomendasi(
            args.tanaman,
            args.n,
            args.p,
            args.k
        )

        print(json.dumps(hasil, indent=2, allow_nan=False))

    except Exception as e:
        print(json.dumps({
            "success": False,
            "error": str(e)
        }))

        sys.exit(1)


if __name__ == "__main__":
    main()