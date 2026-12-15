import json
from pathlib import Path


def convert_structured(input_path, output_path, source, target):
    """Convert JSON, YAML, and TOML documents while keeping their data types."""
    raw = Path(input_path).read_text(encoding="utf-8-sig")
    try:
        if source == "json":
            value = json.loads(raw)
        elif source == "yaml":
            import yaml

            value = yaml.safe_load(raw)
        else:
            import tomlkit

            value = tomlkit.parse(raw).unwrap()

        if target == "json":
            rendered = json.dumps(value, ensure_ascii=False, indent=2, default=str) + "\n"
        elif target == "yaml":
            import yaml

            rendered = yaml.safe_dump(value, allow_unicode=True, sort_keys=False)
        else:
            import tomlkit

            if not isinstance(value, dict):
                raise ValueError("TOML の最上位はオブジェクトである必要があります")
            rendered = tomlkit.dumps(value)
    except ImportError:
        raise
    except Exception as error:
        raise ValueError("入力ファイルの形式または内容を確認してください") from error

    Path(output_path).write_text(rendered, encoding="utf-8", newline="\n")


def make_structured_converter(source, target):
    def convert(input_path, output_path):
        convert_structured(input_path, output_path, source, target)

    convert.__name__ = f"{source}_to_{target}"
    return convert
