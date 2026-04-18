#!/usr/bin/env python3
"""
Preprocess a scanned image for better Tesseract OCR results.
Usage: ocr-preprocess.py <input.png> <output.png>

Steps: grayscale → sharpen → adaptive threshold → denoise
"""
import sys
from PIL import Image, ImageFilter, ImageOps

def preprocess(input_path: str, output_path: str) -> None:
    img = Image.open(input_path)

    if img.mode != 'L':
        img = ImageOps.grayscale(img)

    img = ImageOps.autocontrast(img, cutoff=1)

    img = img.filter(ImageFilter.SHARPEN)

    img = img.point(lambda p: 255 if p > 140 else 0)

    img = img.filter(ImageFilter.MedianFilter(size=3))

    img.save(output_path, 'PNG')

if __name__ == '__main__':
    if len(sys.argv) != 3:
        print(f'Usage: {sys.argv[0]} <input.png> <output.png>', file=sys.stderr)
        sys.exit(1)
    preprocess(sys.argv[1], sys.argv[2])
