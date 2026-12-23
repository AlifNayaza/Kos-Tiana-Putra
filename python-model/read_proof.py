"""Membaca teks pada foto bukti transfer (OCR), lalu mencetaknya sebagai JSON.

Pemakaian: python read_proof.py <path gambar>
Keluaran : {"lines": ["Transfer Berhasil", "Rp 1.150.000", ...]}

Skrip ini hanya MEMBACA. Keputusan lunas atau tidak dibuat aplikasi (PaymentProofVerifier),
sehingga aturannya bisa diuji tanpa Python.

Dibuat ringan: gambar dikecilkan lebih dulu, hanya 2 thread, dan proses langsung selesai
setelah satu gambar (tidak ada layanan yang terus menyala).
"""

import json
import sys

MAX_SIDE = 1280  # cukup untuk teks tangkapan layar HP; gambar lebih besar hanya memperlambat
THREADS = 2


def load(path):
    import numpy as np
    from PIL import Image, ImageOps

    image = Image.open(path)
    image.draft("RGB", (MAX_SIDE, MAX_SIDE))  # JPEG besar didekode langsung pada ukuran kecil
    image = ImageOps.exif_transpose(image).convert("RGB")
    image.thumbnail((MAX_SIDE, MAX_SIDE))

    return np.asarray(image)[:, :, ::-1]  # RGB -> BGR


def join_rows(boxes):
    """Gabungkan potongan teks yang sebaris ("Nominal" + "Rp 1.150.000") dari kiri ke kanan."""
    items = []
    for box, text, score in boxes:
        if float(score) < 0.5:
            continue
        ys = [p[1] for p in box]
        items.append((min(ys), max(ys), min(p[0] for p in box), text.strip()))

    rows = []
    for top, bottom, left, text in sorted(items):
        middle = (top + bottom) / 2
        if rows and rows[-1]["top"] <= middle <= rows[-1]["bottom"]:
            rows[-1]["cells"].append((left, text))
        else:
            rows.append({"top": top, "bottom": bottom, "cells": [(left, text)]})

    return ["  ".join(text for _, text in sorted(row["cells"])) for row in rows]


def main():
    if len(sys.argv) != 2:
        print("Pemakaian: read_proof.py <path gambar>", file=sys.stderr)
        return 2

    from rapidocr_onnxruntime import RapidOCR

    engine = RapidOCR(intra_op_num_threads=THREADS, inter_op_num_threads=1)
    result, _ = engine(load(sys.argv[1]), use_cls=False)
    print(json.dumps({"lines": join_rows(result or [])}))  # ASCII, aman untuk konsol Windows

    return 0


if __name__ == "__main__":
    sys.exit(main())
