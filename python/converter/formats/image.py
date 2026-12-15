import warnings
from statistics import median

# 読み込みを許可する形式。内容から判定し、ここに無い形式（TIFF など）は拒否する。
ALLOWED_INPUT_FORMATS = ["PNG", "JPEG", "WEBP", "BMP", "GIF", "HEIF"]

# 画像の最大画素数。これを超える画像は「画像爆弾」の可能性があるため拒否する。
MAX_PIXELS = 25_000_000

# 出力形式名 -> (Pillow の形式名)
_OUTPUT_FORMATS = {
    "png": "PNG",
    "jpeg": "JPEG",
    "webp": "WEBP",
    "bmp": "BMP",
    "gif": "GIF",
}


def make_converter(target):
    """画像を target 形式（png / jpeg / webp / bmp / gif）へ変換する関数を作る。"""

    pillow_format = _OUTPUT_FORMATS[target]

    def convert(input_path, output_path):
        _convert(input_path, output_path, pillow_format)

    convert.__name__ = f"image_to_{target}"
    return convert


def compress_webp(input_path, output_path):
    """画像を画質を保ちやすい設定で WebP に圧縮する。"""

    image = _prepare(load_image(input_path), "WEBP")
    image.save(output_path, format="WEBP", quality=78, method=6, optimize=True)


def remove_background(input_path, output_path):
    """Make the sampled background transparent in a PNG."""
    _remove_background(input_path, output_path, {})


def convert_with_options(operation, input_path, output_path, options):
    """Convert an image with bounded output quality and optional dimensions."""
    from PIL import Image, ImageOps

    if operation == "image_remove_background":
        _remove_background(input_path, output_path, options)
        return

    target = "webp" if operation == "image_compress_webp" else operation.removeprefix("image_to_")
    if target not in _OUTPUT_FORMATS:
        raise ValueError("未対応の画像変換です")
    image = load_image(input_path)
    if options.get("color_space") == "grayscale":
        if image.mode in ("RGBA", "LA") or (image.mode == "P" and "transparency" in image.info):
            rgba = image.convert("RGBA")
            grayscale = ImageOps.grayscale(rgba)
            grayscale.putalpha(rgba.getchannel("A"))
            image = grayscale
        else:
            image = image.convert("L")
    width = options.get("width")
    height = options.get("height")
    if width or height:
        ratio = min((width or image.width) / image.width, (height or image.height) / image.height)
        size = (max(1, round(image.width * ratio)), max(1, round(image.height * ratio)))
        image = ImageOps.contain(image, size, method=Image.Resampling.LANCZOS)

    if not options.get("preserve_transparency", True) and image.mode in ("RGBA", "LA", "P"):
        rgba = image.convert("RGBA")
        background = Image.new("RGB", rgba.size, (255, 255, 255))
        background.paste(rgba, mask=rgba.getchannel("A"))
        image = background

    pillow_format = _OUTPUT_FORMATS[target]
    image = _prepare(image, pillow_format)
    quality = max(10, min(100, int(options.get("quality", 90))))
    save_options = {}
    if pillow_format in ("JPEG", "WEBP"):
        save_options = {"quality": quality, "optimize": True}
        if pillow_format == "WEBP":
            save_options["method"] = 6
    image.save(output_path, format=pillow_format, **save_options)


def _remove_background(input_path, output_path, options):
    """Make pixels similar to a sampled corner background transparent in a PNG."""
    from PIL import Image, ImageChops, ImageStat

    image = load_image(input_path).convert("RGBA")
    rgb = image.convert("RGB")
    width, height = image.size
    sample_width = min(8, width)
    sample_height = min(8, height)
    corners = [
        (0, 0),
        (width - sample_width, 0),
        (0, height - sample_height),
        (width - sample_width, height - sample_height),
    ]
    tolerance = max(0, min(100, int(options.get("tolerance", 32))))
    softness = max(8, tolerance // 3)
    samples = []

    for left, top in corners:
        sample = rgb.crop((left, top, left + sample_width, top + sample_height))
        samples.append(ImageStat.Stat(sample).mean)

    background = tuple(round(median(channel_values)) for channel_values in zip(*samples))
    difference = ImageChops.difference(rgb, Image.new("RGB", image.size, background))
    distance = ImageChops.lighter(
        ImageChops.lighter(difference.getchannel("R"), difference.getchannel("G")),
        difference.getchannel("B"),
    )

    alpha_table = [
        0 if value <= tolerance else min(255, round((value - tolerance) * 255 / softness))
        for value in range(256)
    ]
    background_alpha = distance.point(alpha_table)
    original_alpha = image.getchannel("A")
    image.putalpha(ImageChops.multiply(original_alpha, background_alpha))
    image.save(output_path, format="PNG", optimize=True)


def image_to_text(input_path, output_path):
    """Tesseract OCR で日本語と英語の文字を抽出する。"""

    import shutil
    import subprocess

    executable = shutil.which("tesseract")
    if executable is None:
        raise ImportError("Tesseract OCR が見つかりません")

    image = load_image(input_path).convert("RGB")
    try:
        result = subprocess.run(
            [executable, "stdin", "stdout", "-l", "jpn+eng", "--psm", "3"],
            input=_image_bytes(image),
            capture_output=True,
            timeout=45,
            check=False,
        )
    except subprocess.TimeoutExpired:
        raise ValueError("文字の読み取りに時間がかかりすぎました") from None
    if result.returncode != 0:
        raise ValueError("文字を読み取れませんでした。日本語 OCR データが必要です")
    text = result.stdout.decode("utf-8", errors="replace").strip()
    if not text:
        raise ValueError("画像から文字を見つけられませんでした")
    with open(output_path, "w", encoding="utf-8", newline="\n") as file:
        file.write(text + "\n")


def _image_bytes(image):
    import io

    buffer = io.BytesIO()
    image.save(buffer, format="PNG")
    return buffer.getvalue()


def load_image(input_path):
    """画像を安全に読み込み、向きを補正した Pillow の画像を返す。

    形式は拡張子ではなく中身で判定し、許可していない形式と巨大な画像は拒否する。
    入力ファイルに起因するエラーはすべて ValueError にする。
    """

    # Pillow は必要になったときだけ読み込む（未導入でもテキスト変換は使えるように）
    from PIL import Image, ImageOps

    if str(input_path).lower().endswith((".heic", ".heif")):
        try:
            import pillow_heif
        except ImportError:
            raise ImportError("HEIC 画像の読み込みには pillow-heif が必要です") from None
        pillow_heif.register_heif_opener()

    Image.MAX_IMAGE_PIXELS = MAX_PIXELS

    try:
        with warnings.catch_warnings():
            # 上限超過の警告を例外にする
            warnings.simplefilter("error", Image.DecompressionBombWarning)

            with Image.open(input_path, formats=ALLOWED_INPUT_FORMATS) as source:
                source.load()
                # GIF アニメは最初のフレームだけを使う（load() 後は先頭フレーム）
                image = ImageOps.exif_transpose(source)
                return image.copy()
    except (Image.DecompressionBombError, Image.DecompressionBombWarning):
        raise ValueError(
            f"画像が大きすぎます（最大 {MAX_PIXELS // 1_000_000} メガピクセル）"
        ) from None
    except Image.UnidentifiedImageError:
        raise ValueError(
            "画像として読み込めません（対応: PNG / JPEG / WebP / BMP / GIF）"
        ) from None
    except (OSError, SyntaxError, ValueError):
        # 途中で切れた画像・壊れた画像など
        raise ValueError("画像データが壊れているため読み込めません") from None


def flatten_to_rgb(image):
    """透明を白背景に合成して RGB にする（JPEG や PDF など、透明を持てない形式向け）。"""

    return _prepare(image, "JPEG")


def _convert(input_path, output_path, pillow_format):
    image = load_image(input_path)
    image = _prepare(image, pillow_format)

    # --- 書き出し（ここの OSError はディスクなど環境の問題として呼び出し側に伝える） ---
    # メタデータ（EXIF など）は引き継がない
    save_options = {}
    if pillow_format == "JPEG":
        save_options = {"quality": 90, "optimize": True}
    elif pillow_format == "WEBP":
        save_options = {"quality": 90}

    image.save(output_path, format=pillow_format, **save_options)


def _prepare(image, pillow_format):
    """出力形式で表現できるモードに整える。"""

    from PIL import Image

    has_alpha = image.mode in ("RGBA", "LA") or (
        image.mode == "P" and "transparency" in image.info
    )

    if pillow_format == "JPEG":
        # JPEG は透明を持てないので白背景に合成する
        if has_alpha:
            rgba = image.convert("RGBA")
            background = Image.new("RGB", rgba.size, (255, 255, 255))
            background.paste(rgba, mask=rgba.getchannel("A"))
            return background
        return image.convert("RGB")

    if pillow_format == "GIF":
        # GIF は 256 色のパレット形式（透明は 1 色のみ）
        return image.convert("RGBA" if has_alpha else "RGB").convert(
            "P", palette=Image.Palette.ADAPTIVE
        )

    if pillow_format == "BMP":
        # BMP は透明を扱いにくいので白背景に合成する
        if has_alpha:
            rgba = image.convert("RGBA")
            background = Image.new("RGB", rgba.size, (255, 255, 255))
            background.paste(rgba, mask=rgba.getchannel("A"))
            return background
        return image.convert("RGB")

    # PNG / WebP は透明を保てる
    if image.mode in ("RGB", "RGBA", "L", "LA"):
        return image
    return image.convert("RGBA" if has_alpha else "RGB")
