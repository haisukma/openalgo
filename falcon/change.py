from pdf2image import convert_from_path
import pytesseract
import os

def pdf_to_text_ocr(pdf_path):
    pages = convert_from_path(pdf_path)
    full_text = ""
    for i, page in enumerate(pages):
        text = pytesseract.image_to_string(page, lang='eng')
        full_text += f"\n\n=== Page {i+1} ===\n{text}"
    return full_text

if __name__ == "__main__":
    pdf_path = "/Users/diajeng/Downloads/Trading/DES_Periode_Kedua_2024_0001.pdf"
    text = pdf_to_text_ocr(pdf_path)
    
    # Print preview
    print(text[:1000])  # hanya tampilkan 1000 karakter pertama

    # Simpan ke file
    with open("des_output_ocr.txt", "w", encoding="utf-8") as f:
        f.write(text)