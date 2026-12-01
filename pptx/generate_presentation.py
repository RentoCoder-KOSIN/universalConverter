"""Universal Converter の発表用 PowerPoint を生成する。

プロジェクト直下で:
  python -m pip install -r pptx/requirements.txt
  python pptx/generate_presentation.py

出力: pptx/Universal_Converter_作品紹介.pptx
"""
from pathlib import Path
from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.util import Inches, Pt

OUT = Path(__file__).resolve().parent / "Universal_Converter_作品紹介.pptx"
# public/css/site.css のテーマ色・背景色を踏襲。スライドごとに背景色は変更しない。
BG, CARD, INK, MUTED, LINE = "F3F6FD", "FFFFFF", "1F2540", "5B6384", "E2E8F5"
BLUE, BLUE_SOFT = "4A6CF7", "E8EDFF"
TEAL, TEAL_SOFT = "1F9D87", "DEF6F1"
ORANGE, ORANGE_SOFT = "F0793F", "FFEADF"
PURPLE, PURPLE_SOFT = "7C5CF0", "EFE9FF"
PINK, PINK_SOFT = "E0508F", "FFE6F1"
GOLD, GOLD_SOFT = "D99A12", "FFF1CF"
FONT = "Yu Gothic"


def rgb(value):
    return RGBColor.from_string(value)


def rect(slide, x, y, w, h, fill=CARD, border=None, rounded=True):
    kind = MSO_SHAPE.ROUNDED_RECTANGLE if rounded else MSO_SHAPE.RECTANGLE
    obj = slide.shapes.add_shape(kind, Inches(x), Inches(y), Inches(w), Inches(h))
    obj.fill.solid()
    obj.fill.fore_color.rgb = rgb(fill)
    if border:
        obj.line.color.rgb = rgb(border)
        obj.line.width = Pt(1)
    else:
        obj.line.fill.background()
    if rounded:
        try:
            obj.adjustments[0] = 0.14
        except (IndexError, AttributeError):
            pass
    return obj


def text(slide, value, x, y, w, h, size=16, color=INK, bold=False,
         align=PP_ALIGN.LEFT, valign=MSO_ANCHOR.TOP):
    shape = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    frame = shape.text_frame
    frame.clear()
    frame.word_wrap = True
    frame.margin_left = Inches(0.04)
    frame.margin_right = Inches(0.04)
    frame.margin_top = Inches(0.02)
    frame.margin_bottom = Inches(0.02)
    frame.vertical_anchor = valign
    for idx, line in enumerate(value.split("\n")):
        paragraph = frame.paragraphs[0] if idx == 0 else frame.add_paragraph()
        paragraph.alignment = align
        paragraph.space_after = Pt(3)
        run = paragraph.add_run()
        run.text = line
        run.font.name = FONT
        run.font.size = Pt(size)
        run.font.bold = bold
        run.font.color.rgb = rgb(color)
    return shape


def badge(slide, label, x, y, w, fill=BLUE_SOFT, fg=BLUE):
    rect(slide, x, y, w, 0.34, fill)
    text(slide, label, x + 0.06, y + 0.035, w - 0.12, 0.25, 10, fg, True,
         PP_ALIGN.CENTER, MSO_ANCHOR.MIDDLE)


def new_slide(prs, number, title=None, subtitle=None):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    slide.background.fill.solid()
    slide.background.fill.fore_color.rgb = rgb(BG)
    # CSS 背景の右上の淡い青・左側の淡い橙の radial-gradient を、同系色の楕円で表現。
    for x, y, w, h, fill in [
        (10.15, -0.45, 3.1, 2.5, "F0F3FC"),
        (10.85, -0.25, 2.5, 1.95, "EEF1FD"),
        (11.55, -0.10, 1.78, 1.42, BLUE_SOFT),
        (-0.95, 5.7, 3.0, 2.0, "FBF7F5"),
        (-0.55, 6.05, 2.45, 1.65, "FFF3EC"),
        (-0.15, 6.45, 1.75, 1.15, ORANGE_SOFT),
    ]:
        oval = slide.shapes.add_shape(MSO_SHAPE.OVAL, Inches(x), Inches(y), Inches(w), Inches(h))
        oval.fill.solid()
        oval.fill.fore_color.rgb = rgb(fill)
        oval.line.fill.background()
    text(slide, "UNIVERSAL CONVERTER", 0.58, 0.22, 4.2, 0.22, 9, MUTED, True)
    rect(slide, 0.58, 0.56, 0.55, 0.045, BLUE, rounded=False)
    text(slide, f"{number:02d}", 12.15, 7.05, 0.5, 0.2, 9, MUTED, False, PP_ALIGN.RIGHT)
    text(slide, "作品紹介  •  Universal Converter", 0.58, 7.05, 4.2, 0.2, 9, MUTED)
    if title:
        text(slide, title, 0.58, 0.88, 11.8, 0.58, 27, INK, True)
    if subtitle:
        text(slide, subtitle, 0.6, 1.52, 11.8, 0.4, 13, MUTED)
    return slide


def card(slide, x, y, w, h, title, body, accent=BLUE, title_size=18, body_size=13):
    rect(slide, x, y, w, h, CARD, LINE)
    rect(slide, x, y, 0.08, h, accent, rounded=False)
    text(slide, title, x + 0.25, y + 0.2, w - 0.45, 0.4, title_size, INK, True)
    text(slide, body, x + 0.25, y + 0.72, w - 0.48, h - 0.85, body_size, MUTED)


def build():
    prs = Presentation()
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)
    prs.core_properties.title = "Universal Converter — 作品紹介"
    prs.core_properties.subject = "ファイル変換 Web アプリの発表資料"
    prs.core_properties.author = "Universal Converter project"

    # 1 表紙
    s = new_slide(prs, 1)
    rect(s, 0.75, 1.15, 11.85, 5.1, CARD, LINE)
    badge(s, "FILE CONVERSION WEB APP", 1.25, 1.68, 2.65)
    text(s, "Universal\nConverter", 1.23, 2.18, 6.8, 1.55, 36, INK, True)
    text(s, "さまざまなファイル形式を、ひとつの画面から。", 1.28, 4.05, 7.6, 0.42, 19, MUTED)
    text(s, "Python の変換エンジン × Laravel の Web アプリケーション", 1.28, 4.68, 7.8, 0.35, 14, INK, True)
    text(s, "プロジェクト作品紹介", 1.28, 5.48, 3.6, 0.3, 11, MUTED)
    for i, (source, target, accent, soft) in enumerate([
        ("CSV", "JSON", BLUE, BLUE_SOFT), ("IMG", "WEBP", TEAL, TEAL_SOFT), ("PDF", "TXT", PURPLE, PURPLE_SOFT)
    ]):
        yy = 2.05 + i * 0.86
        rect(s, 9.32, yy, 2.2, 0.55, soft)
        text(s, source, 9.48, yy + 0.12, 0.68, 0.25, 13, accent, True)
        text(s, "→", 10.22, yy + 0.09, 0.35, 0.3, 18, accent, True, PP_ALIGN.CENTER)
        text(s, target, 10.72, yy + 0.13, 0.67, 0.22, 11, INK, True)

    # 2 課題とねらい
    s = new_slide(prs, 2, "プロジェクトのねらい", "形式ごとに別のツールを探す手間を減らし、変換の入口をひとつにまとめる。")
    card(s, 0.72, 2.2, 3.75, 2.65, "操作をシンプルに", "ファイルと変換形式を選ぶだけ。\n結果は画面からダウンロード。", BLUE)
    card(s, 4.79, 2.2, 3.75, 2.65, "複数カテゴリを統合", "データ・テキスト・画像・音声・動画・PDF・アーカイブに対応。", TEAL)
    card(s, 8.86, 2.2, 3.75, 2.65, "拡張しやすい構造", "変換処理を形式別に分け、登録機構から機能を追加できる設計。", PURPLE)
    badge(s, "ローカル利用を目指す", 2.0, 5.5, 2.45)
    badge(s, "Web ブラウザーから利用", 5.33, 5.5, 2.75, TEAL_SOFT, TEAL)
    badge(s, "Render 公開を目標", 9.0, 5.5, 2.35, GOLD_SOFT, GOLD)

    # 3 構成
    s = new_slide(prs, 3, "システム構成", "それぞれの技術に役割を持たせ、変換エンジンと Web 画面を連携。")
    card(s, 0.72, 2.18, 3.35, 2.55, "Web UI", "HTML / CSS / JavaScript\nファイル・形式を選択\n結果と状態を画面表示", BLUE)
    text(s, "HTTP →", 4.15, 3.18, 0.82, 0.32, 14, BLUE, True, PP_ALIGN.CENTER)
    card(s, 5.05, 2.18, 3.35, 2.55, "Laravel", "リクエスト・入力検証\nPython の起動と制限\nエラー・ダウンロード管理", PURPLE)
    text(s, "Process →", 8.46, 3.18, 0.82, 0.32, 13, PURPLE, True, PP_ALIGN.CENTER)
    card(s, 9.36, 2.18, 3.25, 2.55, "Python", "形式ごとの変換処理\nRegistry で操作を管理\n必要に応じ外部ツール連携", TEAL)
    rect(s, 1.0, 5.18, 11.25, 0.88, "E9EEFB")
    text(s, "Render 用 Dockerfile / render.yaml は作成済み。ビルド・デプロイは未確認。", 1.25, 5.45, 10.75, 0.3, 14, INK, True, PP_ALIGN.CENTER)

    # 4 機能一覧
    s = new_slide(prs, 4, "作品の主な機能", "ファイルの中身を検証し、形式ごとの変換や処理を行う。")
    features = [
        ("データ", "CSV ⇄ JSON", BLUE, BLUE_SOFT),
        ("テキスト", "JSON 整形 / 文字コードを UTF-8 へ", TEAL, TEAL_SOFT),
        ("画像", "PNG・JPEG・WebP・BMP・GIF / 軽量化 / OCR", ORANGE, ORANGE_SOFT),
        ("音声", "MP3・WAV・M4A・FLAC・OGG / 文字起こし", PURPLE, PURPLE_SOFT),
        ("PDF", "テキスト抽出 / ページ画像化 / 画像→PDF", PINK, PINK_SOFT),
        ("動画", "MP4・MOV・WebM / 圧縮 / 音声抽出", GOLD, GOLD_SOFT),
        ("アーカイブ", "ZIP ⇄ tar.gz / ZIP 内容の確認", BLUE, BLUE_SOFT),
        ("仕事・学習", "音声文字起こし / 画像 OCR", TEAL, TEAL_SOFT),
    ]
    for i, (name, detail, accent, soft) in enumerate(features):
        x, y = 0.72 + (i % 2) * 6.03, 2.05 + (i // 2) * 0.92
        rect(s, x, y, 5.7, 0.73, CARD, LINE)
        badge(s, name, x + 0.17, y + 0.19, 1.45, soft, accent)
        text(s, detail, x + 1.8, y + 0.2, 3.68, 0.36, 11, INK, True)
    text(s, "画像: Pillow / PDF: pypdf・pypdfium2 / 音声・動画: FFmpeg / OCR: Tesseract が必要。", 0.9, 6.0, 11.5, 0.3, 11, MUTED, False, PP_ALIGN.CENTER)

    # 5 利用フロー
    s = new_slide(prs, 5, "利用者の操作フロー", "選択から変換結果の取得までをひとつの画面で提供する。")
    steps = [("01", "ファイルを選ぶ", "選択またはドロップ", BLUE, BLUE_SOFT),
             ("02", "変換を選ぶ", "種類・出力形式", TEAL, TEAL_SOFT),
             ("03", "変換を実行", "入力を検証して処理", PURPLE, PURPLE_SOFT),
             ("04", "結果を受け取る", "ファイルをダウンロード", ORANGE, ORANGE_SOFT)]
    for i, (num, title, detail, accent, soft) in enumerate(steps):
        x = 0.7 + i * 3.15
        rect(s, x, 2.45, 2.68, 2.15, CARD, LINE)
        badge(s, num, x + 0.2, 2.72, 0.68, soft, accent)
        text(s, title, x + 0.2, 3.45, 2.3, 0.38, 15, INK, True)
        text(s, detail, x + 0.2, 3.97, 2.28, 0.35, 11, MUTED)
        if i < 3:
            text(s, "→", x + 2.73, 3.24, 0.36, 0.35, 20, accent, True, PP_ALIGN.CENTER)
    rect(s, 1.08, 5.22, 11.15, 0.83, BLUE_SOFT)
    text(s, "ブラウザーでの実操作・画面表示は、今後の確認項目。", 1.35, 5.48, 10.6, 0.3, 14, BLUE, True, PP_ALIGN.CENTER)

    # 6 安全性
    s = new_slide(prs, 6, "安全に扱うための工夫", "受け取ったファイルを安全に処理できるよう、制約と後始末を用意。")
    card(s, 0.72, 2.15, 3.75, 2.12, "サイズと時間", "全体のアップロード上限は既定 50 MB。\n変換別の時間・容量制限も設定。", BLUE)
    card(s, 4.79, 2.15, 3.75, 2.12, "入力を検査", "拡張子だけに頼らず内容を判定。\n不正形式や危険な ZIP を拒否。", TEAL)
    card(s, 8.86, 2.15, 3.75, 2.12, "作業領域を保護", "同時実行数を制限。\n処理後に一時ファイルを削除。", PURPLE)
    rect(s, 1.0, 4.72, 11.25, 1.0, CARD, LINE)
    text(s, "結果は変換後にダウンロードで返し、変換結果をサーバーに保存しない設計。", 1.28, 5.03, 10.7, 0.35, 14, INK, True, PP_ALIGN.CENTER)
    text(s, "例: 画像 25 メガピクセルまで / 音声 3 分まで / 動画 60 秒まで（形式別の詳細制限あり）", 0.9, 5.95, 11.5, 0.3, 11, MUTED, False, PP_ALIGN.CENTER)

    # 7 開発状況
    s = new_slide(prs, 7, "開発状況と今後", "できていることと未確認のことを区別し、次の検証を明確にする。")
    card(s, 0.72, 2.1, 5.75, 2.3, "実装済み", "• Python の変換エンジンと形式登録\n• Laravel 連携・入力検証・ダウンロード\n• 複数カテゴリの変換・安全制限\n• PROJECT.md 記載のテスト: Python 132 件 / Laravel 47 件成功", TEAL, 18, 12)
    card(s, 6.78, 2.1, 5.75, 2.3, "これから確認", "• ブラウザーでの実操作と画面表示\n• Docker イメージのビルド\n• Render へのデプロイ\n• 公開 URL での正常系・異常系テスト", ORANGE, 18, 12)
    rect(s, 1.05, 4.85, 11.15, 0.95, BLUE_SOFT)
    text(s, "次のステップ: ブラウザー確認 → Docker ビルド → Render 公開後の動作確認", 1.32, 5.15, 10.6, 0.32, 14, BLUE, True, PP_ALIGN.CENTER)

    prs.save(OUT)
    print(f"PowerPoint を出力しました: {OUT}")


if __name__ == "__main__":
    build()
