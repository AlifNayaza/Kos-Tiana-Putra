"""Membuat gambar bukti transfer CONTOH untuk demo dan pengujian (bukan bukti asli).

Pemakaian: python sample_proof.py <berkas keluaran.png> <data JSON>
"""

import json
import sys

from PIL import Image, ImageDraw, ImageFont

INK, SOFT, LINE, GREEN = "#17202b", "#5b6673", "#d5dbe2", "#1f7a4a"


def main():
    out, data = sys.argv[1], json.loads(sys.argv[2])
    rows = data["rows"]
    image = Image.new("RGB", (720, 360 + 92 * len(rows)), "white")
    draw = ImageDraw.Draw(image)
    font = lambda size: ImageFont.load_default(size)

    draw.rectangle((0, 0, 720, 76), fill="#ffc52e")
    draw.text((360, 38), "CONTOH - BUKAN BUKTI ASLI", font=font(30), fill=INK, anchor="mm")
    draw.text((360, 138), data["title"], font=font(38), fill=GREEN, anchor="mm")
    draw.text((360, 212), data["amount"], font=font(56), fill=INK, anchor="mm")
    draw.line((48, 270, 672, 270), fill=LINE, width=2)

    y = 306
    for label, value in rows:
        draw.text((48, y), label, font=font(24), fill=SOFT)
        draw.text((672, y), value, font=font(27), fill=INK, anchor="ra")
        draw.line((48, y + 58, 672, y + 58), fill=LINE, width=1)
        y += 92

    image.save(out)


if __name__ == "__main__":
    main()
