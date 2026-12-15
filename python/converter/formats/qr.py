from pathlib import Path


def text_to_qr(input_path, output_path):
    import qrcode

    content = Path(input_path).read_text(encoding="utf-8-sig").strip()
    if not content:
        raise ValueError("QR コードにする文字を入力してください")
    if len(content) > 2000:
        raise ValueError("文字数は 2,000 文字以内にしてください")
    image = qrcode.make(content, error_correction=qrcode.constants.ERROR_CORRECT_M)
    image.save(output_path)
