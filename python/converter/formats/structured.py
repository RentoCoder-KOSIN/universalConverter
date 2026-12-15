import json
import xml.etree.ElementTree as ET
from pathlib import Path


def convert_structured(input_path, output_path, source, target):
    """Convert structured documents while keeping their data types where possible."""
    raw = Path(input_path).read_text(encoding="utf-8-sig")
    try:
        if source == "json":
            value = json.loads(raw)
        elif source == "yaml":
            import yaml

            value = yaml.safe_load(raw)
        elif source == "toml":
            import tomlkit

            value = tomlkit.parse(raw).unwrap()
        else:
            value = _xml_to_value(ET.fromstring(raw))

        if target == "json":
            rendered = json.dumps(value, ensure_ascii=False, indent=2, default=str) + "\n"
        elif target == "yaml":
            import yaml

            rendered = yaml.safe_dump(value, allow_unicode=True, sort_keys=False)
        elif target == "toml":
            import tomlkit

            if not isinstance(value, dict):
                raise ValueError("TOML の最上位はオブジェクトである必要があります")
            rendered = tomlkit.dumps(value)
        else:
            root_name = "root"
            if isinstance(value, dict) and len(value) == 1:
                root_name, value = next(iter(value.items()))
            root = ET.Element(_safe_xml_name(str(root_name)))
            _value_to_xml(root, value)
            rendered = ET.tostring(root, encoding="unicode", xml_declaration=True) + "\n"
    except ImportError:
        raise
    except Exception as error:
        raise ValueError("入力ファイルの形式または内容を確認してください") from error

    Path(output_path).write_text(rendered, encoding="utf-8", newline="\n")


def _safe_xml_name(name):
    import re

    safe = re.sub(r"[^A-Za-z0-9_.-]", "_", name)
    if not safe or not re.match(r"[A-Za-z_]", safe):
        safe = "item_" + safe
    return safe


def _value_to_xml(parent, value):
    if isinstance(value, dict):
        for key, item in value.items():
            child = ET.SubElement(parent, _safe_xml_name(str(key)))
            _value_to_xml(child, item)
    elif isinstance(value, list):
        for item in value:
            child = ET.SubElement(parent, "item")
            _value_to_xml(child, item)
    elif value is not None:
        parent.text = str(value).lower() if isinstance(value, bool) else str(value)


def _xml_to_value(element):
    children = list(element)
    if not children:
        return element.text or ""
    values = {}
    for child in children:
        value = _xml_to_value(child)
        if child.tag in values:
            if not isinstance(values[child.tag], list):
                values[child.tag] = [values[child.tag]]
            values[child.tag].append(value)
        else:
            values[child.tag] = value
    return {element.tag: values}


def make_structured_converter(source, target):
    def convert(input_path, output_path):
        convert_structured(input_path, output_path, source, target)

    convert.__name__ = f"{source}_to_{target}"
    return convert
