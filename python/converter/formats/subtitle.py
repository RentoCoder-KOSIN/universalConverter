import re
from pathlib import Path

_TIMESTAMP = re.compile(r"^(?:(\d{2}):)?(\d{2}):(\d{2})[,.](\d{3})$")


def subtitle_convert(input_path, output_path):
    source = Path(input_path)
    target = Path(output_path).suffix.lower()
    text = source.read_text(encoding="utf-8-sig")
    blocks = _parse_vtt(text) if source.suffix.lower() == ".vtt" else _parse_srt(text)
    if not blocks:
        raise ValueError("字幕を読み取れませんでした")
    if target == ".vtt":
        rendered = "WEBVTT\n\n" + "\n\n".join(_render_vtt(block) for block in blocks) + "\n"
    else:
        rendered = "\n\n".join(_render_srt(index, block) for index, block in enumerate(blocks, 1)) + "\n"
    Path(output_path).write_text(rendered, encoding="utf-8", newline="\n")


def _parse_srt(text):
    blocks = []
    for item in re.split(r"\r?\n\s*\r?\n", text.strip()):
        lines = item.splitlines()
        time_index = next((i for i, line in enumerate(lines) if " --> " in line), None)
        if time_index is None:
            continue
        start, end = _timestamps(lines[time_index])
        caption = "\n".join(lines[time_index + 1:]).strip()
        if caption:
            blocks.append((start, end, caption))
    return blocks


def _parse_vtt(text):
    return _parse_srt(re.sub(r"\A\ufeff?WEBVTT[^\n]*\n", "", text.strip(), count=1))


def _timestamps(line):
    parts = line.split(" --> ", 1)
    start, end = (part.split()[0] for part in parts)
    return _normalize_time(start), _normalize_time(end)


def _normalize_time(value):
    match = _TIMESTAMP.match(value.replace(".", ","))
    if not match:
        raise ValueError("字幕の時刻形式が正しくありません")
    hours = match.group(1) or "00"
    return f"{hours}:{match.group(2)}:{match.group(3)},{match.group(4)}"


def _render_srt(index, block):
    return f"{index}\n{block[0]} --> {block[1]}\n{block[2]}"


def _render_vtt(block):
    return f"{block[0].replace(',', '.')} --> {block[1].replace(',', '.')}\n{block[2]}"
